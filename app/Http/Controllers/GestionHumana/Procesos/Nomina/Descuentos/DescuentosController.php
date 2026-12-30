<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Descuentos;

use App\Database;
use App\Http\Controllers\Controller;
use DateTime;
use Modules\GestionHumana\Descuento\InvalidDescuento;
use Modules\GestionHumana\Descuento\LimiteLibranza;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\Novedad\NovedadNomina;
use PhpOffice\PhpSpreadsheet\IOFactory;

class DescuentosController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:gestion-humana/procesos/nomina/menu');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/descuentos/crear"],
                "cargar" => ["mostrar" => checkPermiso("w"),"funcion" => "isModal=true","nombre" => "Cargar descuentos"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/descuentos/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/menu"],
            ];
            $data['titulo_pagina'] = "Descuentos de nómina";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "hum";
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Nomina/descuentos.js";
            $this->view->getView($this, "descuentos-buscar", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function crear()
    {
        if (checkPermiso("w", "gestion-humana/procesos/nomina/menu")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/descuentos/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/descuentos/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/descuentos/buscar"],
            ];
            $data['titulo_pagina'] = "Descuentos de nómina";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "hum";
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Nomina/descuentos.js";
            $this->view->getView($this, "descuentos-crear", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $id = '')
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intId = $id;
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w", "gestion-humana/procesos/nomina/menu"),"url" => URL."/gestion-humana/procesos/nomina/descuentos/crear"],
                "guardar" => ["mostrar" => checkPermiso("u", "gestion-humana/procesos/nomina/menu"),"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/descuentos/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/descuentos/ver/$intId"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/descuentos/buscar"],
            ];
            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Descuentos de nómina";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "hum";
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Nomina/descuentos.js";
            $this->view->getView($this, "descuentos-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function plantilla()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $data['titulo_pagina'] = "PLANTILLA DESCUENTOS DE NÓMINA";
            $data['modulo'] = "GESTIÓN HUMANA";
            $data['nombre_archivo'] = "plantilla_descuentos_nomina_".random_int(0, mt_getrandmax()) * 1000;
            $this->view->getView($this, "descuentos-plantilla", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function getData()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $arrResponse = [
                "variables_pago" => $this->model->selectVariablesPago(),
                "variables_ret" => $this->model->selectVariablesRetenciones(),
                "variables_ssf" => $this->model->selectVariablesSsf(),
                "contratos" => $this->model->selectContratos(),
                "normas" => $this->normas(),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Cuánto cabe cada mes de las cuotas (docs/es/gestion-humana/descuentos.md).
     *
     * POST codigo (contrato), consecutivo, modo_pago, variable_retencion y data (cuotas en JSON).
     */
    public function cupo()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $limite = new LimiteLibranza(Database::connection());
            $arrCuotas = json_decode($_POST['data'] ?? '', true);
            echo json_encode([
                "status" => true,
                "clase" => $limite->clase((string) ($_POST['modo_pago'] ?? ''), (string) ($_POST['variable_retencion'] ?? ''))->value,
                "meses" => $limite->meses(intval($_POST['codigo'] ?? 0), is_array($arrCuotas) ? $arrCuotas : [], intval($_POST['consecutivo'] ?? 0)),
            ], JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $arrData = json_decode($_POST['data'], true);
            if (empty($_POST['codigo']) || empty($_POST['cuotas']) || empty($_POST['valor']) || empty($arrData)
            || empty($_POST['descripcion']) || empty($_POST['modo_pago']) || empty($_POST['variable_retencion'])) {
                $arrResponse = ["status" => false,"msg" => "Error de datos"];
            } else {
                $strFecha = strClean($_POST['fecha']);
                $strTercero = strClean($_POST['tercero']);
                $intContrato = intval($_POST['codigo']);
                $intValorDeuda = floatval($_POST['valor']);
                $intCuotas = intval($_POST['cuotas']);
                $intConsecutivo = intval($_POST['consecutivo']);
                $strDescripcion = replaceChar(strClean($_POST['descripcion']));
                $strModoPago = strClean($_POST['modo_pago']);
                $strVariableRetencion = strClean($_POST['variable_retencion']);

                try {
                    $limite = new LimiteLibranza(Database::connection());
                    $limite->exigir($intContrato, $limite->clase($strModoPago, $strVariableRetencion), $arrData, $intConsecutivo);
                } catch (InvalidDescuento $error) {
                    echo json_encode(["status" => false,"msg" => $error->getMessage()], JSON_UNESCAPED_UNICODE);
                    die();
                }

                $opcion = "";
                $request = 0;
                $arrAntes = $intConsecutivo == 0 ? null : NovedadNomina::Descuento->foto(Database::connection(), $intConsecutivo);
                if ($intConsecutivo == 0) {
                    if (checkPermiso("w")) {
                        $opcion = 1;

                        $request = $this->model->insertData(
                            $strDescripcion,
                            $strFecha,
                            $intContrato,
                            $intValorDeuda,
                            $intCuotas,
                            $strModoPago,
                            $strVariableRetencion,
                            $strTercero
                        );
                        $id = $request;
                    }
                } else {
                    if (checkPermiso("u")) {
                        $opcion = 2;
                        $id = $intConsecutivo;
                        $request = $this->model->updateData(
                            $intConsecutivo,
                            $strDescripcion,
                            $strFecha,
                            $intContrato,
                            $intValorDeuda,
                            $intCuotas,
                            $strModoPago,
                            $strVariableRetencion,
                            $strTercero
                        );
                    }
                }
                if ($request !== "existe" && $request > 0) {
                    $this->model->insertDet($id, $arrData);
                    if ($opcion == 1) {
                        insertAuditoria("hum_auditoria", "hum_funciones_id", 5, "crear", $request, "Descuentos de nomina", "hum_funciones", $this->detalle($id));
                        $arrResponse = ["status" => true,"msg" => "Datos guardados correctamente.","id" => $request];
                    } else {
                        insertAuditoria("hum_auditoria", "hum_funciones_id", 5, "editar", $intConsecutivo, "Descuentos de nomina", "hum_funciones", $this->detalle($id, $arrAntes));
                        $arrResponse = ["status" => true,"msg" => "Datos actualizados correctamente."];
                    }
                } elseif ($request == "existe") {
                    $arrResponse = ["status" => false,"msg" => "El contrato ya tiene este descuento asignado, debe pagarlo por completo o desactivarlo para crear uno nuevo."];
                } else {
                    $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, inténte de nuevo."];
                }
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getEdit()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intId = intval($_POST['codigo']);
            $request = $this->model->selectEdit($intId);
            if (empty($request)) {
                $arrResponse = ["status" => false,"consecutivo" => searchConsec("humretenempleados ", "id") - 1];
            } else {
                $arrResponse = [
                "status" => true,
                "data" => $request,
                "variables_pago" => $this->model->selectVariablesPago(),
                "variables_ret" => $this->model->selectVariablesRetenciones(),
                "variables_ssf" => $this->model->selectVariablesSsf(),
                "contratos" => $this->model->selectContratos(),
                "normas" => $this->normas(),
                "consecutivos" => getConsecutivos("humretenempleados", "id")];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getSearch()
    {
        if (!empty($_SESSION)) {
            $strFechaInicial = strClean($_POST['fecha_inicial']);
            $strFechaFinal = strClean($_POST['fecha_final']);
            $strDocumento = strClean($_POST['documento']);
            $intPaginas = intval($_POST['paginas']);
            $intPaginaNow = intval($_POST['pagina']);
            $intContrato = strClean($_POST['contrato']);
            $strDescripcion = strClean($_POST['descripcion']);
            $request = $this->model->selectSearch($intPaginas, $intPaginaNow, $strFechaInicial, $strFechaFinal, $strDocumento, $intContrato, $strDescripcion);
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function changeData()
    {
        if (checkPermiso("d", "gestion-humana/procesos/nomina/menu")) {
            $id = intval($_POST['id']);
            $idContrato = intval($_POST['contrato']);
            $idRetencion = strClean($_POST['retencion']);
            $estado = $_POST['estado'];
            if ($estado === "S") {
                try {
                    (new LimiteLibranza(Database::connection()))->exigirReactivacion($id);
                } catch (InvalidDescuento $error) {
                    echo json_encode(["status" => false,"msg" => $error->getMessage()], JSON_UNESCAPED_UNICODE);
                    die();
                }
            }
            $arrAntes = NovedadNomina::Descuento->foto(Database::connection(), $id);
            $request = $this->model->updateStatus($id, $idContrato, $idRetencion, $estado);
            if ($request != 1) {
                $arrResponse = ["status" => false,"msg" => "Error"];
            } else {
                insertAuditoria("hum_auditoria", "hum_funciones_id", 5, "editar", $id, "Descuentos de nomina", "hum_funciones", $this->detalle($id, $arrAntes));
                $arrResponse = ["status" => true];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function upload()
    {
        if (checkPermiso("w", "gestion-humana/procesos/nomina/menu")) {
            $arrContratos = $this->model->selectContratos();
            $tmpfname = $_FILES['file']['tmp_name'];
            $excelReader = IOFactory::createReaderForFile($tmpfname);
            $excelObj = $excelReader->load($tmpfname);
            $sheet = $excelObj->getSheet(0);
            $lastRow = $sheet->getHighestRow();
            $errores = [];
            $limite = new LimiteLibranza(Database::connection());
            $objFecha = new DateTime();

            for ($i = 4; $i <= $lastRow ; $i++) {
                $intContrato = intval($sheet->getCell("A$i")->getValue());
                $intValorDeuda = doubleval($sheet->getCell("B$i")->getValue());
                $intCuotas = intval($sheet->getCell("C$i")->getValue());
                $strModoPago = strtoupper(replaceChar(strClean($sheet->getCell("D$i")->getValue())));
                $strVariableRetencion = replaceChar(strClean($sheet->getCell("E$i")->getValue()));
                $variablePago = replaceChar(strClean($sheet->getCell("F$i")->getValue()));
                $strDescripcion = strtoupper(replaceChar(strClean($sheet->getCell("G$i")->getValue())));
                if ($intContrato == 0 || $intValorDeuda == 0.0 || $intCuotas == 0 || $strModoPago == "" || $strVariableRetencion == "" || $variablePago == "" || $strDescripcion == "") {
                    array_push($errores, [
                        "fila" => $i,
                        "contrato" => $intContrato ?: "",
                        "valor" => $intValorDeuda ?: "",
                        "cuotas" => $intCuotas ?: "",
                        "modo_pago" => $strModoPago,
                        "retencion" => $strVariableRetencion,
                        "tipo_pago" => $variablePago,
                        "descripcion" => $strDescripcion,
                    ]);
                } else {
                    $arrCuotas = [];
                    $strFecha = $objFecha->format("Y-m-d");
                    $strTercero = array_first(is_array($arrContratos) ? array_filter($arrContratos, fn ($e) => $intContrato == $e['codigo']) : [])['tercero'] ?? '';
                    if ($strTercero === '') {
                        array_push($errores, ["fila" => $i,"motivo" => "el contrato {$intContrato} no existe o está terminado."]);
                        continue;
                    }
                    $intValorCuota = round($intValorDeuda / $intCuotas);
                    for ($j = 0; $j < $intCuotas ; $j++) {
                        $mes = clone $objFecha;
                        $mes->modify("last day of +$j month");
                        array_push($arrCuotas, [
                            "tipo_pago" => $variablePago,
                            "cuota" => $j + 1,
                            "valor" => $intValorCuota,
                            "mes" => $mes->format("Y-m"),
                            "estado" => "S"
                        ]);
                    }
                    try {
                        $limite->exigir($intContrato, $limite->clase($strModoPago, $strVariableRetencion), $arrCuotas);
                    } catch (InvalidDescuento $error) {
                        array_push($errores, ["fila" => $i,"motivo" => $error->getMessage()]);
                        continue;
                    }
                    $request = $this->model->insertData(
                        $strDescripcion,
                        $strFecha,
                        $intContrato,
                        $intValorDeuda,
                        $intCuotas,
                        $strModoPago,
                        $strVariableRetencion,
                        $strTercero
                    );
                    $this->model->insertDet($request, $arrCuotas);
                    insertAuditoria("hum_auditoria", "hum_funciones_id", 5, "crear", $request, "Descuentos de nomina", "hum_funciones", $this->detalle($request));
                }
            }
            if (!empty($errores)) {
                $arrResponse = ["status" => false,"msg" => "Algunos descuentos no se han podido cargar.","errores" => $errores];
            } else {
                $arrResponse = ["status" => true,"msg" => "Descuentos cargados correctamente."];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    private function normas(): array
    {
        return (new NormaRepository(Database::connection()))->catalogo(ConceptoNorma::Descuentos);
    }

    /** Lo que va en el detalle de la auditoría. */
    private function detalle(int $intId, ?array $arrAntes = null): array
    {
        return json_decode(NovedadNomina::Descuento->auditar(Database::connection(), $intId, $arrAntes)->toJson(), true);
    }
}
