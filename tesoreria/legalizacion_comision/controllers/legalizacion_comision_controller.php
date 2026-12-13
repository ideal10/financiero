<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../models/legalizacion_comision_model.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    class legalizacionController extends legalizacionModel {
        /* crear */
        public function get() {
            if (!empty($_SESSION)) {
                $arrResponse = [
                   "terceros" => getTerceros(),
                   "obligaciones" => $this->get_obligaciones(),
                   "conceptos" => $this->get_conceptos_contables()
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        public function getCuentaContable() {
            if (!empty($_SESSION)) {
                $arrResponse = [
                   "cuenta" => $this->get_cuenta_contable($_POST["codigo"]),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        public function save() {
            if (!empty($_SESSION)) {
                $fecha = $_POST["fecha"] != "" ? $_POST["fecha"] : date("Y-m-d");
                $codObligacion = $_POST["codObligacion"] != "" ? $_POST["codObligacion"] : "";
                $valorObligacion = $_POST["valorObligacion"] != "" ? $_POST["valorObligacion"] : 0;
                $detale = $_POST["detalle"] != "" ? $_POST["detalle"] : "";
                $valorLegalizacion = $_POST["valorLegalizacion"] != "" ? $_POST["valorLegalizacion"] : 0;
                $docBeneficiario = $_POST["docBeneficiario"] != "" ? $_POST["docBeneficiario"] : "";
                $codRP = $_POST["codRp"] != "" ? $_POST["codRp"] : "";
                $vigencia = $_POST["vigencia"] != "" ? $_POST["vigencia"] : date("Y");
                $items = json_decode($_POST["items"], true);
                $nombres = $_POST['nombres'] ?? [];

                $form = [
                    "fecha" => $fecha,
                    "codObligacion" => $codObligacion,
                    "valorObligacion" => $valorObligacion,
                    "detalle" => $detale,
                    "valorLegalizacion" => $valorLegalizacion
                ];


                $result = $this->insert_cab($form);
                $arrGuardado = ["status" => false, "msg" => "Error al guardar!"];
                if ($result !== false && $result["id"] > 0) {
                    $this->insert_det($items, $result["consecutivo"], $codRP, $vigencia, $docBeneficiario, $form["codObligacion"]);
                    $arrGuardado = $this->save_voucher((int) $result["consecutivo"], (string) $_SESSION["cedulausu"]);
                    $arrGuardado["msg"] = $arrGuardado["status"] ? "" : "No se guardó la legalización: ".$arrGuardado["msg"];
                }
                if ($arrGuardado["status"]) {
                    //Realizar guardado de anexos en la carpeta de legalizaciones (App\Storage)
                    if (!empty($_FILES['pdf_files']) && isset($_FILES['pdf_files']['name']) && is_array($_FILES['pdf_files']['name'])) {
                        $files = $_FILES['pdf_files'];
                        $nombresArr = $_POST['nombres'] ?? [];
                        foreach ($files['name'] as $i => $origName) {
                            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                                $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($origName));
                                $newName = $result["consecutivo"] . '_' . time() . '_' . $i . '_' . $safeName;
                                $archivo = [
                                    'name' => $origName,
                                    'tmp_name' => $files['tmp_name'][$i],
                                    'error' => $files['error'][$i],
                                    'size' => $files['size'][$i],
                                ];
                                try {
                                    // Guardar registro en la BD con la ruta relativa
                                    $relativePath = \App\Storage::uploads()->storeUpload($archivo, 'anexos/legalizaciones', $newName);
                                    $docNombre = $nombresArr[$i] ?? $safeName;
                                    $this->insertAnexos($result["consecutivo"], $docNombre, $relativePath);
                                } catch (\App\Storage\StorageException) {
                                    // El anexo rechazado o fallido queda registrado en el log de storage
                                }
                            }
                        }
                    }
                    
                    $arrResponse = [
                        "id" => $result["consecutivo"],
                        "status" => true,
                        "msg" => "Guardado existoso con el consecutivo $result[consecutivo]",
                    ];
                }
                else {
                    $arrResponse = [
                        "status" => false,
                        "msg" => $arrGuardado["msg"],
                    ];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        /* buscar */
        public function search() {
            if (!empty($_SESSION)) {

                $arrResponse = [
                    "data" => $this->get_data_legalizacion(),
                    "fechaBloqueo" => getFechaBlock($_SESSION["cedulausu"])
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        public function anular() {
            if (!empty($_SESSION)) {
                $fechaBloqueo = getFechaBlock($_SESSION["cedulausu"]);
                $consecutivo = $_POST["consecutivo"];
                $fecha = $_POST["fecha"];
                if ($fecha > $fechaBloqueo) {
                    $request = $this->update_status($consecutivo, "N", (string) $_SESSION["cedulausu"]);

                    if (!$request["status"] && $request["msg"] != "") {
                        $arrResponse = [
                            "status" => false,
                            "msg" => $request["msg"],
                        ];
                    } else if ($request["status"]) {
                        $arrResponse = [
                            "status" => true,
                            "msg" => "Anulado existoso!",
                        ];
                    } else {
                        $arrResponse = [
                            "status" => false,
                            "msg" => "Error al anular!",
                        ];
                    }
                } else {
                    $arrResponse = [
                        "status" => false,
                        "msg" => "Fecha de documento ha sido bloqueda, no se puede anular!"
                    ];
                }
                
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        /* visualizar */
        public function visualizar() {
            if (!empty($_SESSION)) {
                $consectivo = $_POST["consecutivo"];
                $arrResponse = [
                    "data" => $this->get_data_visualizar($consectivo),
                    "items" => $this->get_data_visualizar_items($consectivo),
                    "anexos" => array_map([$this, 'withAnexoUrl'], $this->get_data_anexos($consectivo) ?: []),
                    "consecutivos" => getConsecutivos('teso_legalizacion', 'consecutivo')
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        /**
         * $anexo with the file.php link of its stored file as anexo_url ("" when
         * the stored path is not a valid upload path).
         *
         * @param  array{nombre_documento: string, anexo: string}  $anexo
         * @return array{nombre_documento: string, anexo: string, anexo_url: string}
         */
        private function withAnexoUrl(array $anexo): array {
            try {
                $anexo['anexo_url'] = \App\Storage::uploads()->url((string) $anexo['anexo']);
            } catch (\App\Storage\StorageException) {
                $anexo['anexo_url'] = "";
            }
            return $anexo;
        }
    }

    if($_POST){
        $obj = new legalizacionController();
        $accion = $_POST["action"];
        
        if ($accion == "get") {
            $obj->get();
        } else if ($accion == "cuentaContable") {
            $obj->getCuentaContable();
        } else if ($accion == "save") {
            $obj->save();
        } else if ($accion == "search") {
            $obj->search();
        } else if ($accion == "anular") {
            $obj->anular();
        } else if ($accion == "visualizar") {
            $obj->visualizar();
        }
    }
?>