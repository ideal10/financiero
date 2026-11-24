<?php
require_once '../../../Librerias/core/Helpers.php';
require_once '../../../PHPExcel/Classes/PHPExcel.php';
require_once '../../../PHPExcel/Classes/PHPExcel/IOFactory.php';
require_once '../models/registro_models.php';
session_start();
header('Content-Type: application/json');
class registroController extends cdpModel
{
    /* crear */
    public function get()
    {

        if (checkPermiso("r", "ccp-registroContratoCrear")) {
            $arrResponse = array(
                "areas" => $this->get_areas(),
                "contratos_gobernacion" => $this->getContratos("gobernacion"),
                "contratos_secop" => $this->getContratos("secop"),
            );
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function dataSolicitud()
    {
        if (checkPermiso("r", "ccp-registroContratoCrear")) {
            $cdp = $_POST["codCdp"];
            $arrResponse = array(
                "dataSolicitud" => $this->get_data_solicitud($cdp)
            );
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getAreaSupervisor()
    {
        if (checkPermiso("r", "ccp-registroContratoCrear")) {
            $cedulaSupervisor = $_POST["cedulaSupervisor"];
            $arrResponse = array(
                "areas" => $this->get_area_supervisor($cedulaSupervisor) == null ? '' : $this->get_area_supervisor($cedulaSupervisor)
            );
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function bancosTercero()
    {
        if (checkPermiso("r", "ccp-registroContratoCrear")) {
            $documento = $_POST["documento"];
            $arrResponse = array(
                "bancos" => $this->get_bancos($documento)
            );
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function articulosAlmacen()
    {
        if (checkPermiso("r", "ccp-registroContratoCrear")) {
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];
            $searchArticulo = $_POST['search_articulo'];
            $searchUnspsc = $_POST['search_unspsc'];
            $result = $this->getAllArticulos($limitePagina, $paginaActual, $searchArticulo, $searchUnspsc);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        }
    }

    public function carguePlantillaInventario()
    {
        if (checkPermiso("r", "ccp-registroContratoCrear")) {
            $arrResponse = [];
            $rows = [];
            $errors = [];

            if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                $arrResponse = [
                    "status" => false,
                    "msg"    => "No se recibió el archivo de la plantilla o se produjo un error al subirlo."
                ];
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                die();
            }

            $tmpfname = $_FILES['file']['tmp_name'];

            try {
                $excelReader = PHPExcel_IOFactory::createReaderForFile($tmpfname);
                $excelObj    = $excelReader->load($tmpfname);
            } catch (Exception $e) {
                $arrResponse = [
                    "status" => false,
                    "msg"    => "No fue posible leer la plantilla. Verifique que corresponda al formato generado por el sistema."
                ];
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                die();
            }

            $hojaDatos       = $excelObj->getSheet(0);
            // Fila máxima según PHPExcel (puede incluir filas vacías formateadas)
            $lastRowFormatos = $hojaDatos->getHighestRow();
            // Ajustar para que solo considere hasta la última fila con código de inventario (columna A)
            for ($r = $lastRowFormatos; $r >= 5; $r--) {
                $codigoTmp = trim((string)$hojaDatos->getCell("A$r")->getValue());
                if ($codigoTmp !== "") {
                    $lastRowFormatos = $r;
                    break;
                }
                // Si ninguna fila desde 5 tiene datos en A, no se procesa nada
                if ($r == 5 && $codigoTmp === "") {
                    $lastRowFormatos = 4;
                }
            }

            // Helper para normalizar números (quita separadores de miles, espacios y adapta coma/punto)
            $normalizarNumero = function ($valor) {
                if (is_null($valor)) return "";
                if (is_numeric($valor)) return (string)$valor;

                $valor = trim((string)$valor);
                if ($valor === "") return "";

                // Quitar espacios (incluye espacio no separable)
                $valor = str_replace([" ", "\xC2\xA0"], "", $valor);

                $tienePunto = strpos($valor, ".") !== false;
                $tieneComa  = strpos($valor, ",") !== false;

                if ($tienePunto && $tieneComa) {
                    // Asumir formato 1.234,56 -> 1234.56
                    $valor = str_replace(".", "", $valor);
                    $valor = str_replace(",", ".", $valor);
                } elseif (!$tienePunto && $tieneComa) {
                    // Asumir formato 1234,56 -> 1234.56
                    $valor = str_replace(",", ".", $valor);
                }

                // Quitar cualquier otro carácter extraño (moneda, etc.)
                $valor = preg_replace('/[^0-9.\-]/', '', $valor);

                return $valor;
            };

            // La información comienza en la fila 5 (fila 4 son encabezados)
            for ($i = 5; $i <= $lastRowFormatos; $i++) {
                $codigoArticulo = trim((string)$hojaDatos->getCell("A$i")->getValue());
                $dataArticulos = $this->getDatosArticulo($codigoArticulo);
                // Usar getCalculatedValue para soportar fórmulas también en nombre y unidad
                $cantidadCell = $hojaDatos->getCell("D$i");
                $valorUnitCell = $hojaDatos->getCell("E$i");
                $subtotalCell = $hojaDatos->getCell("F$i");

                $nombreArticulo = $dataArticulos['nombre'];
                $unidadMedida   = $dataArticulos['unidad'];
                $cantidad       = $normalizarNumero($cantidadCell->getCalculatedValue());
                $valorUnitario  = $normalizarNumero($valorUnitCell->getCalculatedValue());
                $subTotal       = $normalizarNumero($subtotalCell->getCalculatedValue());
                // Si toda la fila está vacía, la omitimos
                if (
                    $codigoArticulo === "" &&
                    $nombreArticulo === "" &&
                    $unidadMedida === "" &&
                    $cantidad === "" &&
                    $valorUnitario === "" &&
                    $subTotal === ""
                ) {
                    continue;
                }

                $rowErrors = [];
                $subTotalFloat = null;

                if ($codigoArticulo === "") {
                    $rowErrors[] = "El código de inventario es obligatorio.";
                }

                // Validar cantidad
                if ($cantidad === null || $cantidad === "") {
                    $rowErrors[] = "La cantidad es obligatoria.";
                } elseif (!is_numeric($cantidad)) {
                    $rowErrors[] = "La cantidad debe ser numérica.";
                } else {
                    $cantidadFloat = floatval($cantidad);
                    if (abs($cantidadFloat - round($cantidadFloat, 2)) > 0.000001) {
                        $rowErrors[] = "La cantidad solo puede tener máximo dos decimales.";
                    }
                }

                // Validar valor unitario
                if ($valorUnitario === null || $valorUnitario === "") {
                    $rowErrors[] = "El valor unitario es obligatorio.";
                } elseif (!is_numeric($valorUnitario)) {
                    $rowErrors[] = "El valor unitario debe ser numérico.";
                } else {
                    $valorUnitFloat = floatval($valorUnitario);
                    if (abs($valorUnitFloat - round($valorUnitFloat, 2)) > 0.000001) {
                        $rowErrors[] = "El valor unitario solo puede tener máximo dos decimales.";
                    }
                }

                // Calcular subtotal en servidor (Cantidad x Valor unitario, con 2 decimales)
                if (empty($rowErrors)) {
                    $subTotalFloat = round(floatval($cantidad) * floatval($valorUnitario), 2);
                }

                if (!empty($rowErrors)) {
                    $errors[] = [
                        "fila"    => $i,
                        "errores" => $rowErrors
                    ];
                    continue;
                }

                // Fila válida: se agrega al arreglo de datos ya formateado
                $rows[] = [
                    "codigo_articulo"  => $codigoArticulo,
                    "nombre_articulo"  => $nombreArticulo,
                    "unidad_medida"    => $unidadMedida,
                    "cantidad"         => number_format((float)$cantidad, 2, '.', ''),
                    "valor_unitario"   => number_format((float)$valorUnitario, 2, '.', ''),
                    "subtotal"         => number_format((float)$subTotalFloat, 2, '.', ''),
                ];
            }

            if (!empty($errors)) {
                $arrResponse = [
                    "status" => false,
                    "msg"    => "Se encontraron errores en la plantilla de inventario.",
                    "errors" => $errors
                ];
            } else {
                $arrResponse = [
                    "status" => true,
                    "msg"    => "Plantilla cargada correctamente.",
                    "data"   => $rows
                ];
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function save()
    {
        if (checkPermiso("w", "ccp-registroContratoCrear")) {
            $intCodigo = intval($_POST['consecutivo']);
            $intId = intval($_POST['id']);
            $numContrato = trim($_POST["numContrato"]);
            $secopCodigo = trim($_POST["secop_codigo"]);
            $tipoDocumento = $_POST["tipo_documento"];
            $esAdicionContrato = (isset($_POST['es_adicion_contrato']) && ($_POST['es_adicion_contrato'] === "true" || $_POST['es_adicion_contrato'] === "1")) ? 1 : 0;
            $contratoPrincipal = isset($_POST['contrato_principal']) ? trim($_POST['contrato_principal']) : "";
            $registroIdPrincipal = isset($_POST['registro_id_principal']) ? intval($_POST['registro_id_principal']) : 0;
            $vigencia = !empty($_POST["fecha"]) ? date("Y", strtotime($_POST["fecha"])) : "";

            if ($esAdicionContrato == 1 && $contratoPrincipal === "") {
                echo json_encode(array("status" => false, "msg" => "Debe seleccionar el contrato principal."), JSON_UNESCAPED_UNICODE);
                die();
            }

            if ($tipoDocumento != 2) {
                if ($numContrato === "") {
                    echo json_encode(array("status" => false, "msg" => "El número de contrato no puede quedar vacío."), JSON_UNESCAPED_UNICODE);
                    die();
                }

                if ($secopCodigo === "") {
                    echo json_encode(array("status" => false, "msg" => "El código SECOP no puede quedar vacío."), JSON_UNESCAPED_UNICODE);
                    die();
                }

                if ($esAdicionContrato == 0) {
                    if ($this->valida_exist_contrato($numContrato, $vigencia, $intCodigo) > 0) {
                        echo json_encode(array("status" => false, "msg" => "El número de contrato ya se encuentra registrado en la vigencia actual."), JSON_UNESCAPED_UNICODE);
                        die();
                    }

                    if ($this->valida_exist_secop($secopCodigo, $vigencia, $intCodigo) > 0) {
                        echo json_encode(array("status" => false, "msg" => "El código SECOP ya se encuentra registrado en la vigencia actual."), JSON_UNESCAPED_UNICODE);
                        die();
                    }
                }
            }

            $objeto = trim($_POST["objeto"]);
            if ($esAdicionContrato == 1) {
                $objetoLimpio = preg_replace('/^Adici(o|ó)n\s*-\s*/iu', '', $objeto);
                $objeto = "Adicion - " . trim($objetoLimpio);
            }

            $cab = [
                "id" => $intId,
                "consecutivo" => $intCodigo,
                "tipo_contrato_gobernacion" => intval($_POST["tipo_contrato_gobernacion"]),
                "tipo_secop" => intval($_POST["tipo_contrato_secop"]),
                "fecha_inicio" => $_POST["fecha_inicio"],
                "fecha_terminacion" => $_POST["fecha_terminacion"],
                "fecha" => $_POST["fecha"],
                "cdp" => $_POST["codCdp"],
                "contrato" => $numContrato,
                "tercero" => $_POST["tercero"],
                "objeto" => $objeto,
                "plazo" => $_POST["plazo"],
                "plazo_dias" => $_POST["plazo_dias"],
                "garantias" => $_POST["garantias"],
                "valor" => $_POST["valor"],
                "formaPago" => $_POST["formaPago"],
                "cuentaBanco" => $_POST["cuentaBanco"],
                "tipo_documento" => $tipoDocumento,
                "tipo_contrato" => $_POST['tipo_contrato'],
                "id_solicitud" => $_POST['id_solicitud'],
                "numero_acto" => $_POST['numero_acto'],
                "fecha_acto" => $_POST['fecha_acto'],
                "secop_url" => $_POST['secop_url'],
                "secop_codigo" => $secopCodigo,
                "es_adicion" => $esAdicionContrato,
                "es_adicion_contrato" => $esAdicionContrato,
                "contrato_principal" => $contratoPrincipal,
                "registro_id_principal" => $registroIdPrincipal,
                "supervisor" => $_POST['supervisor'],
                "ingresa_almacen" => $_POST['ingresa_almacen'],
                "cesion_contrato" => $_POST["cesion_contrato"]
            ];
            $opcion = "";
            $items = !empty($_POST["items"]) ? json_decode($_POST["items"], true) : [];
            $articulos = !empty($_POST["articulos"]) ? json_decode($_POST["articulos"], true) : [];
            if (!is_array($items)) $items = [];
            if (!is_array($articulos)) $articulos = [];
            $arrAdiciones = json_decode($_POST["adiciones"], true);
            if ($intCodigo == 0) {
                $opcion = 1;
                $request = $this->insert_cab($cab, $items, $articulos);
                $intId = $request;
            } else {
                $opcion = 2;
                $request = $this->update_cab($intCodigo, $cab, $items, $arrAdiciones, $articulos);
            }

            if ($request > 0) {
                $this->setDocumentos($intId);
                if ($opcion == 1) {
                    $arrResponse = array("status" => true, "msg" => "Guardado exitoso!", "id" => $intId);
                } else {
                    $arrResponse = array("status" => true, "msg" => "Datos actualizados!");
                }
            } else {
                $arrResponse = array("status" => false, "msg" => "Error en guardado!");
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
    public function setDocumentos($intCodigo)
    {
        if ($_FILES) {
            //Archivos precontractuales
            if ($_FILES['precontractual_compras']) {
                $strExtension = "." . explode(".", $_FILES['precontractual_compras']['name'])[1];
                $ruta = 'precontractual_certificado_plan_compras_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['precontractual_compras'], $ruta);
                $this->insertDocumento($intCodigo, "precontractual", "certificado_plan_compras", $ruta);
            }
            if ($_FILES['precontractual_proyectos']) {
                $strExtension = "." . explode(".", $_FILES['precontractual_proyectos']['name'])[1];
                $ruta = 'precontractual_certificado_banco_proyectos_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['precontractual_proyectos'], $ruta);
                $this->insertDocumento($intCodigo, "precontractual", "certificado_banco_proyectos", $ruta);
            }
            if ($_FILES['precontractual_disponibilidad']) {
                $strExtension = "." . explode(".", $_FILES['precontractual_disponibilidad']['name'])[1];
                $ruta = 'precontractual_certificado_disponibilidad_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['precontractual_disponibilidad'], $ruta);
                $this->insertDocumento($intCodigo, "precontractual", "certificado_disponibilidad", $ruta);
            }
            if ($_FILES['precontractual_sector']) {
                $strExtension = "." . explode(".", $_FILES['precontractual_sector']['name'])[1];
                $ruta = 'precontractual_estudio_sector_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['precontractual_sector'], $ruta);
                $this->insertDocumento($intCodigo, "precontractual", "estudio_sector", $ruta);
            }
            if ($_FILES['precontractual_previo']) {
                $strExtension = "." . explode(".", $_FILES['precontractual_previo']['name'])[1];
                $ruta = 'precontractual_estudio_previo_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['precontractual_previo'], $ruta);
                $this->insertDocumento($intCodigo, "precontractual", "estudio_previo", $ruta);
            }
            if ($_FILES['precontractual_matriz']) {
                $strExtension = "." . explode(".", $_FILES['precontractual_matriz']['name'])[1];
                $ruta = 'precontractual_matriz_riesgos_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['precontractual_matriz'], $ruta);
                $this->insertDocumento($intCodigo, "precontractual", "matriz_riesgos", $ruta);
            }
            if ($_FILES['precontractual_otro']) {
                $strExtension = "." . explode(".", $_FILES['precontractual_otro']['name'])[1];
                $ruta = 'precontractual_otro_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['precontractual_otro'], $ruta);
                $this->insertDocumento($intCodigo, "precontractual", "otro", $ruta);
            }
            //Archivos contractuales
            if ($_FILES['contractual_pliego']) {
                $strExtension = "." . explode(".", $_FILES['contractual_pliego']['name'])[1];
                $ruta = 'contractual_pliego_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['contractual_pliego'], $ruta);
                $this->insertDocumento($intCodigo, "contractual", "pliego_condiciones", $ruta);
            }
            if ($_FILES['contractual_resolucion']) {
                $strExtension = "." . explode(".", $_FILES['contractual_resolucion']['name'])[1];
                $ruta = 'contractual_resolucion_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['contractual_resolucion'], $ruta);
                $this->insertDocumento($intCodigo, "contractual", "resolucion_adjudicacion", $ruta);
            }
            if ($_FILES['contractual_contrato']) {
                $strExtension = "." . explode(".", $_FILES['contractual_contrato']['name'])[1];
                $ruta = 'contractual_contrato_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['contractual_contrato'], $ruta);
                $this->insertDocumento($intCodigo, "contractual", "contrato", $ruta);
            }
            if ($_FILES['contractual_designacion']) {
                $strExtension = "." . explode(".", $_FILES['contractual_designacion']['name'])[1];
                $ruta = 'contractual_designacion_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['contractual_designacion'], $ruta);
                $this->insertDocumento($intCodigo, "contractual", "designacion_interventoria", $ruta);
            }
            if ($_FILES['contractual_otro']) {
                $strExtension = "." . explode(".", $_FILES['contractual_otro']['name'])[1];
                $ruta = 'contractual_otro_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['contractual_otro'], $ruta);
                $this->insertDocumento($intCodigo, "contractual", "otro", $ruta);
            }
            //Archivos postcontractuales
            if ($_FILES['postcontractual_aprobacion']) {
                $strExtension = "." . explode(".", $_FILES['postcontractual_aprobacion']['name'])[1];
                $ruta = 'postcontractual_aprobacion_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['postcontractual_aprobacion'], $ruta);
                $this->insertDocumento($intCodigo, "postcontractual", "aprobacion", $ruta);
            }
            if ($_FILES['postcontractual_acta_inicio']) {
                $strExtension = "." . explode(".", $_FILES['postcontractual_acta_inicio']['name'])[1];
                $ruta = 'postcontractual_acta_inicio_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['postcontractual_acta_inicio'], $ruta);
                $this->insertDocumento($intCodigo, "postcontractual", "acta_inicio", $ruta);
            }
            if ($_FILES['postcontractual_informes']) {
                $strExtension = "." . explode(".", $_FILES['postcontractual_informes']['name'])[1];
                $ruta = 'postcontractual_informes_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['postcontractual_informes'], $ruta);
                $this->insertDocumento($intCodigo, "postcontractual", "informes", $ruta);
            }
            if ($_FILES['postcontractual_modificaciones']) {
                $strExtension = "." . explode(".", $_FILES['postcontractual_modificaciones']['name'])[1];
                $ruta = 'postcontractual_modificaciones_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['postcontractual_modificaciones'], $ruta);
                $this->insertDocumento($intCodigo, "postcontractual", "modificaciones", $ruta);
            }
            if ($_FILES['postcontractual_acta_terminacion']) {
                $strExtension = "." . explode(".", $_FILES['postcontractual_acta_terminacion']['name'])[1];
                $ruta = 'postcontractual_acta_terminacion_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['postcontractual_acta_terminacion'], $ruta);
                $this->insertDocumento($intCodigo, "postcontractual", "acta_terminacion", $ruta);
            }
            if ($_FILES['postcontractual_acta_liquidacion']) {
                $strExtension = "." . explode(".", $_FILES['postcontractual_acta_liquidacion']['name'])[1];
                $ruta = 'postcontractual_acta_liquidacion_' . $intCodigo . '_' . bin2hex(random_bytes(6)) . $strExtension;
                uploadFile($_FILES['postcontractual_acta_liquidacion'], $ruta);
                $this->insertDocumento($intCodigo, "postcontractual", "acta_liquidacion", $ruta);
            }
        }
    }

    /* buscar */
    public function search()
    {
        if (checkPermiso("r", "ccp-registroContratoCrear")) {
            $intPaginas = intval($_POST['paginas']);
            $intPaginaNow = intval($_POST['pagina']);
            $strBuscar = replaceChar(strClean($_POST['buscar']));
            $strCodigo = strClean($_POST['codigo']);
            $strCdp = strClean($_POST['cdp']);
            $strContrato = strClean($_POST['contrato']);
            $codigoSecop = strClean($_POST['codigo_secop']);
            $strTercero = strClean($_POST['tercero']);
            $intArea = intval($_POST['area']);
            $strFechaInicial = strClean($_POST['fecha_inicial']);
            $strFechaFinal = strClean($_POST['fecha_final']);
            $strEsAdicion = isset($_POST['es_adicion']) ? strClean($_POST['es_adicion']) : "";
            $strTipoBusqueda = strClean($_POST['tipo_busqueda']);
            if ($strTipoBusqueda == "buscar") {
                $arrResponse = $this->get_data_search($intPaginas, $intPaginaNow, $strCdp, $strContrato, $strBuscar, $strTercero, $strCodigo, $strFechaInicial, $strFechaFinal, $codigoSecop, $strEsAdicion);
            } else if ($strTipoBusqueda == "terceros" || $strTipoBusqueda == "supervisor") {
                $arrResponse = getPaginacionTerceros($intPaginas, $intPaginaNow, $strBuscar);
            } else if ($strTipoBusqueda == "cdp") {
                $arrResponse = getPaginacionCdpContratos($intPaginas, $intPaginaNow, $strFechaInicial, $strFechaFinal, $intArea, $strBuscar, $strCdp);
            } else if ($strTipoBusqueda == "contratos") {
                $arrResponse = $this->get_contratos_vigencia($intPaginas, $intPaginaNow, $strBuscar);
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function anula()
    {
        if (checkPermiso("d", "ccp-registroContratoCrear")) {
            $id = $_POST["id"];
            $result = $this->anula_registro($id);
            if ($result) {
                $arrResponse = array(
                    "status" => true,
                    "msg" => "Anulado exitoso!"
                );
            } else {
                $arrResponse = array(
                    "status" => false,
                    "msg" => "Error en anulado!"
                );
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    /* editar */
    public function visualizar()
    {
        if (checkPermiso("r", "ccp-registroContratoCrear")) {
            $id = intval($_POST["id"]);
            $dataCab = $this->get_data_edit($id);
            $dataDet = $this->get_data_edit_items($dataCab["consecutivo"]);
            $dataArticulos = $this->get_data_edit_articulos($dataCab["consecutivo"]);
            $dataAdiciones = $this->selectDetAdiciones($id);
            $dataDocumentos = [
                "precontractual" => [
                    "certificado_plan_compras" => $this->selectDocumento($id, "precontractual", "certificado_plan_compras"),
                    "certificado_banco_proyectos" => $this->selectDocumento($id, "precontractual", "certificado_banco_proyectos"),
                    "certificado_disponibilidad" => $this->selectDocumento($id, "precontractual", "certificado_disponibilidad"),
                    "estudio_sector" => $this->selectDocumento($id, "precontractual", "estudio_sector"),
                    "estudio_previo" => $this->selectDocumento($id, "precontractual", "estudio_previo"),
                    "matriz_riesgos" => $this->selectDocumento($id, "precontractual", "matriz_riesgos"),
                    "otro" => $this->selectDocumento($id, "precontractual", "otro"),
                ],
                "contractual" => [
                    "pliego_condiciones" => $this->selectDocumento($id, "contractual", "pliego_condiciones"),
                    "resolucion_adjudicacion" => $this->selectDocumento($id, "contractual", "resolucion_adjudicacion"),
                    "contrato" => $this->selectDocumento($id, "contractual", "contrato"),
                    "designacion_interventoria" => $this->selectDocumento($id, "contractual", "designacion_interventoria"),
                    "otro" => $this->selectDocumento($id, "contractual", "otro"),
                ],
                "postcontractual" => [
                    "aprobacion" => $this->selectDocumento($id, "postcontractual", "aprobacion"),
                    "acta_inicio" => $this->selectDocumento($id, "postcontractual", "acta_inicio"),
                    "informes" => $this->selectDocumento($id, "postcontractual", "informes"),
                    "modificaciones" => $this->selectDocumento($id, "postcontractual", "modificaciones"),
                    "acta_terminacion" => $this->selectDocumento($id, "postcontractual", "acta_terminacion"),
                    "acta_liquidacion" => $this->selectDocumento($id, "postcontractual", "acta_liquidacion"),
                ]
            ];

            $arrResponse = array(
                "arrCab" => $dataCab,
                "arrDet" => $dataDet,
                "arrArticulos" => $dataArticulos,
                "arrAdiciones" => $dataAdiciones,
                "arrDocumentos" => $dataDocumentos,
                "arrIds" => $this->get_consecutivos()
            );
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getSearchTerceros()
    {
        if (checkPermiso("r", "ccp-registroContratoCrear")) {
            $tercero = $_POST["tercero"];
            $terceros = $this->getSearchTercerosContratos($tercero);

            $arrResponse = array(
                "terceros" => $terceros
            );
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}

if ($_POST) {
    $obj = new registroController();
    $accion = $_POST["action"];
    if ($accion == "get") {
        $obj->get();
    } else if ($accion == "dataSolicitud") {
        $obj->dataSolicitud();
    } else if ($accion == "save") {
        $obj->save();
    } else if ($accion == "bancos") {
        $obj->bancosTercero();
    } else if ($accion == "getSearch") {
        $obj->search();
    } else if ($accion == "anula") {
        $obj->anula();
    } else if ($accion == "visualizar") {
        $obj->visualizar();
    } else if ($accion == "searchTerceros") {
        $obj->getSearchTerceros();
    } else if ($accion == "getAreaSupervisor") {
        $obj->getAreaSupervisor();
    } else if ($accion == "getDataArticulos") {
        $obj->articulosAlmacen();
    } else if ($accion == "carguePlantillaInventario") {
        $obj->carguePlantillaInventario();
    }
}
