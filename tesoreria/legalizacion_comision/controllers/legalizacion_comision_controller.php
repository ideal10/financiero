<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../models/legalizacion_comision_model.php';
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    header('Content-Type: application/json');
    class legalizacionController extends legalizacionModel {
        /* crear */
        public function get() {
            if (!empty($_SESSION)) {
                $arrResponse = array(
                   "terceros" => getTerceros(),
                   "obligaciones" => $this->get_obligaciones(),
                   "conceptos" => $this->get_conceptos_contables()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        public function getCuentaContable() {
            if (!empty($_SESSION)) {
                $arrResponse = array(
                   "cuenta" => $this->get_cuenta_contable($_POST["codigo"]),
                );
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

                $form = array(
                    "fecha" => $fecha,
                    "codObligacion" => $codObligacion,
                    "valorObligacion" => $valorObligacion,
                    "detalle" => $detale,
                    "valorLegalizacion" => $valorLegalizacion
                );


                $result = $this->insert_cab($form);
                if ($result["id"] > 0) {
                    $this->insert_det($items, $result["consecutivo"], $codRP, $vigencia, $docBeneficiario, $form["codObligacion"]);
                    //Realizar guardado de anexos
                    // Guardar archivos en carpeta /anexos/legalizaciones
                    $baseAnexos = __DIR__ . '/../../../anexos';
                    $destDir = $baseAnexos . '/legalizaciones';
                    if (!is_dir($baseAnexos)) {
                        mkdir($baseAnexos, 0755, true);
                    }
                    if (!is_dir($destDir)) {
                        mkdir($destDir, 0755, true);
                    }

                    if (!empty($_FILES['pdf_files']) && isset($_FILES['pdf_files']['name']) && is_array($_FILES['pdf_files']['name'])) {
                        $files = $_FILES['pdf_files'];
                        $nombresArr = $_POST['nombres'] ?? [];
                        foreach ($files['name'] as $i => $origName) {
                            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                                $tmpName = $files['tmp_name'][$i];
                                if (is_uploaded_file($tmpName)) {
                                    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($origName));
                                    $newName = $result["consecutivo"] . '_' . time() . '_' . $i . '_' . $safeName;
                                    $targetPath = $destDir . '/' . $newName;
                                    if (move_uploaded_file($tmpName, $targetPath)) {
                                        // Guardar registro en la BD con la ruta relativa
                                        $relativePath = 'anexos/legalizaciones/' . $newName;
                                        $docNombre = $nombresArr[$i] ?? $safeName;
                                        $this->insertAnexos($result["consecutivo"], $docNombre, $relativePath);
                                    }
                                }
                            }
                        }
                    }
                    
                    $arrResponse = array(
                        "id" => $result["consecutivo"],
                        "status" => true,
                        "msg" => "Guardado existoso con el consecutivo $result[consecutivo]",
                    );
                }
                else {
                    $arrResponse = array(
                        "status" => false,
                        "msg" => "Error al guardar!",
                    );
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        /* buscar */
        public function search() {
            if (!empty($_SESSION)) {

                $arrResponse = array(
                    "data" => $this->get_data_legalizacion(),
                    "fechaBloqueo" => getFechaBlock($_SESSION["cedulausu"])
                );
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
                    $request = $this->update_status($consecutivo, "N");

                    if ($request) {
                        $arrResponse = array(
                            "status" => true,
                            "msg" => "Anulado existoso!",
                        );
                    } else {
                        $arrResponse = array(
                            "status" => false,
                            "msg" => "Error al anular!",
                        );
                    }
                } else {
                    $arrResponse = array(
                        "status" => false,
                        "msg" => "Fecha de documento ha sido bloqueda, no se puede anular!"
                    );
                }
                
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
        }

        /* visualizar */
        public function visualizar() {
            if (!empty($_SESSION)) {
                $consectivo = $_POST["consecutivo"];
                $arrResponse = array(
                    "data" => $this->get_data_visualizar($consectivo),
                    "items" => $this->get_data_visualizar_items($consectivo),
                    "anexos" => $this->get_data_anexos($consectivo),
                    "consecutivos" => getConsecutivos('teso_legalizacion', 'consecutivo')
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
            }
            die();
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