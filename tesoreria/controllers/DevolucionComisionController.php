<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../models/DevolucionComisionModel.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    header('Content-Type: application/json');
    class DevolucionComisionController extends DevolucionComisionModel {
        public function getInitialDataCreate() {
            if(!empty($_SESSION)){
                $arrResponse = [
                    "obligaciones" => $this->getAllObligaciones(),
                    "bancos" => getCuentasBancos(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save() {
            if(!empty($_SESSION)){
                // Preparar datos de formulario
                $formulario = [
                    "fecha" => $_POST["fecha"],
                    "cod_obligacion" => $_POST["cod_obligacion"],
                    "valor_obligacion" => round($_POST["valor_obligacion"], 2),
                    "valor_devolucion" => round($_POST["valor_devolucion"], 2),
                    "cuenta_bancaria" => (string) $_POST["cuenta_bancaria"],
                    "cuenta_contable" => (string) $_POST["cuenta_contable"],
                    "detalle" => strClean(replaceChar($_POST["detalle"])),
                    "doc_tercero" => (string) $_POST["doc_tercero"]
                ];

                try {
                    $this->beginTransaction();
                    // Insertar en Tesorería
                    $id = $this->insertDevolucionTesoreria($formulario);
            
                    if ($id <= 0) {
                        throw new Exception("Error al guardar en Tesorería.");
                    }
            
                    // Insertar en Contabilidad (rechazado: se revierte la devolución en Tesorería)
                    $this->insertDevolucionContabilidad($id, $formulario, (string) $_SESSION['cedulausu']);
            
                    // Insertar en Presupuesto
                    // $presupuestoSuccess = $this->insertDevolucionPresupuesto($id, $formulario);
                    // if (!$presupuestoSuccess) {
                    //     // Revertir las operaciones en Tesorería y Contabilidad si Presupuesto falla
                    //     $this->revertirDevolucionTesoreria($id);
                    //     $this->revertirDevolucionContabilidad($id);
                    //     throw new Exception("Error al guardar en Presupuesto.");
                    // }
            
                    $this->commit();

                    //Auditoria
                    $this->create_auditoria("Crear", $id);

                    // Respuesta exitosa
                    $arrResponse = [
                        "status" => true,
                        "msg" => "Guardado exitoso de devolución de comisión!",
                        "id" => $id
                    ];
                } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                    $this->rollBack();
                    $arrResponse = [
                        "status" => false,
                        "msg" => "No se guardó la devolución de comisión: ".$e->getMessage(),
                    ];
                } catch (Exception $e) {
                    $this->rollBack();
                    // Respuesta de error
                    $arrResponse = [
                        "status" => false,
                        "msg" => "Error en guardado de devolución de comisión.",
                        "error" => $e->getMessage(),
                    ];
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getInitialDataSearch() {
            if(!empty($_SESSION)){
                $txt_search = $_POST["txt_search"];
                $fecha_ini = $_POST["fecha_ini"];
                $fecha_fin = $_POST["fecha_fin"];
                $limite_pagina = $_POST["limite_pagina"];
                $pagina_actual = $_POST["pagina_actual"];
                $request = $this->getAllDevoluciones($txt_search, $fecha_ini, $fecha_fin, $limite_pagina, $pagina_actual);
                $total_paginas = $request['total'];
                $startPage = max(1, $pagina_actual - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                    $startPage = max(1, $total_paginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $total_paginas+1);
                $arrResponse = [
                    "fecha_bloqueo" => getFechaBlock($_SESSION["cedulausu"]),
                    "devoluciones" => $request["data"],
                    "start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$total_paginas
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function anular() {
            if(!empty($_SESSION)) {
                $id = $_POST["id"];

                try {
                    $this->beginTransaction();
                    $this->anulaDevolucion($id, (string) $_SESSION['cedulausu']);
                    $this->commit();
                    $this->create_auditoria("Anular", $id);

                    $arrResponse = [
                        "status" => true,
                        "msg" => "Anulada devolución de comisión $id!",
                    ];
                } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                    $this->rollBack();
                    $arrResponse = [
                        "status" => false,
                        "msg" => "No se anuló la devolución de comisión: ".$e->getMessage(),
                    ];
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }

        public function getInitialDataView() {
            if(!empty($_SESSION)){
                $id = $_POST["consecutivo"];
                $arrResponse = [
                    "data" => $this->getDevolucionId($id),
                    "consecutivos" => $this->getAllIds()
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new DevolucionComisionController();
        $accion = $_POST["action"];
        
        if ($accion == "getIniDataCreate") {
            $obj->getInitialDataCreate();
        } else if ($accion == "save") {
            $obj->save();
        } else if ($accion == "getDataSearch") {
            $obj->getInitialDataSearch();   
        } else if ($accion == "anular") {
            $obj->anular();
        } else if ($accion == "getDataView") {
            $obj->getInitialDataView();
        }
    }
?>