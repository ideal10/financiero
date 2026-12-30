<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Liquidacion;

use App\Audit\AuditDetail;
use App\Database;
use App\Http\Controllers\Controller;
use CalculosNovedadModel;
use HelperVarios;
use Modules\GestionHumana\Liquidacion\AjustesManuales;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\GestionHumana\Liquidacion\Planilla;
use Modules\GestionHumana\Liquidacion\Retroactivo;
use Modules\GestionHumana\Liquidacion\RetroactivoRepository;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use NovedadModel;

HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/NovedadModel");
HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/CalculosNovedadModel");

class LiquidacionController extends Controller
{
    private $novedad;
    private $calculo;

    /** Los que la planilla muestra con formato. */
    private const array EDITABLES = [
        'valor_arl', 'valor_salud_empleado', 'valor_salud_empresa', 'valor_pension_empleado', 'valor_pension_empresa', 'valor_fondo',
        'valor_aporte_ccf', 'valor_aporte_sena', 'valor_aporte_icbf', 'valor_aporte_inst', 'valor_aporte_esap',
    ];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:gestion-humana/procesos/nomina/menu');
        $this->novedad = new NovedadModel();
        $this->calculo = new CalculosNovedadModel();

        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function buscarPlanilla()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/planilla/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/planilla/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/menu"],
            ];
            $data['vue'] = true;
            $data['titulo_pagina'] = "Planilla";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "hum";
            $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
            $this->view->getView($this, "planilla-buscar", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function crearPlanilla()
    {
        if (checkPermiso("w", "gestion-humana/procesos/nomina/menu")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/planilla/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/planilla/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/planilla/buscar"],
            ];
            $data['vue'] = true;
            $data['titulo_pagina'] = "Planilla";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "hum";
            $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
            $this->view->getView($this, "planilla-crear", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function verPlanilla(string $id = '')
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intId = intval($id);
            $request = $this->model->selectLiquidacion($intId);
            $estado = $request['estado'];
            $flag = false;
            if ($estado == "S" && $request['solicitud'] == '' && $request['tipo'] == 2 && checkPermiso("u")) {
                $flag = true;
            }
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/planilla/crear"],
                "guardar" => ["mostrar" => $flag ,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/planilla/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/planilla/ver/$intId"],
                "excel" => ["mostrar" => true,"funcion" => "exportData('excel',$id)"],
                "pdf" => ["mostrar" => true,"funcion" => "exportData('pdf',$id)"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/planilla/buscar"],
            ];
            $data['vue'] = true;
            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Planilla";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "hum";
            $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
            $this->view->getView($this, "planilla-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/pagos/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/menu"],
            ];
            $data['vue'] = true;
            $data['titulo_pagina'] = "Pago empleados y descuentos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "hum";
            $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
            $this->view->getView($this, "pagos-buscar", $data);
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
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/pagos/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/pagos/buscar"],
            ];
            $data['vue'] = true;
            $data['titulo_pagina'] = "Pago empleados y descuentos";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "hum";
            $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
            $this->view->getView($this, "pagos-crear", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $id = '')
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intId = intval($id);
            $request = $this->model->selectLiquidacion($intId);
            $estado = $request['estado'];
            $flag = false;
            if ($estado == "S" && $request['solicitud'] == '' && !$request['planilla'] && checkPermiso("u")) {
                $flag = true;
            }
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/pagos/crear"],
                "guardar" => ["mostrar" => $flag,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/pagos/ver/$intId"],
                "excel" => ["mostrar" => true,"funcion" => "exportData('excel',$id)"],
                "pdf" => ["mostrar" => true,"funcion" => "exportData('pdf',$id)"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/pagos/buscar"],
            ];
            $data['vue'] = true;
            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Pago empleados y descuentos";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "hum";
            $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
            $this->view->getView($this, "pagos-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excel(string $id = '')
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intTipo = intval($_POST['tipo']);
            $intId = intval($id);

            $request = $this->model->selectLiquidacion($intId);
            $liquidacion = $this->model->ordenarLiquidacion($request);

            $data['liquidacion'] = $liquidacion;
            $data['modulo'] = "GESTIÓN HUMANA";
            if ($intTipo == 1) {
                $data['titulo_pagina'] = "PAGO EMPLEADOS Y DESCUENTOS";
                $data['nombre_archivo'] = "liquidacion_pago_empleados_descuentos_".random_int(0, mt_getrandmax()) * 1000;
                $this->view->getView($this, "pagos-excel", $data);
            } else {
                $data['titulo_pagina'] = "PLANILLA";
                $data['nombre_archivo'] = "liquidacion_planilla_".random_int(0, mt_getrandmax()) * 1000;
                $this->view->getView($this, "planilla-excel", $data);
            }
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function pdf(string $id = '')
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intTipo = intval($_POST['tipo']);
            $intId = intval($id);

            $request = $this->model->selectLiquidacion($intId);
            $liquidacion = $this->model->ordenarLiquidacion($request);

            $data['liquidacion'] = $liquidacion;
            $data['modulo'] = "GESTIÓN HUMANA";

            if ($intTipo == 1) {
                $data['titulo_pagina'] = "PAGO EMPLEADOS Y DESCUENTOS";
                $data['nombre_archivo'] = "liquidacion_pago_empleados_descuentos_".random_int(0, mt_getrandmax()) * 1000;
                $this->view->getView($this, "pagos-pdf", $data);
            } else {
                $data['titulo_pagina'] = "PLANILLA";
                $data['nombre_archivo'] = "liquidacion_planilla_".random_int(0, mt_getrandmax()) * 1000;
                $this->view->getView($this, "planilla-pdf", $data);
            }
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function getData()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            if ($_POST) {
                $intTipo = intval($_POST['tipo']);
                $intRetroactivo = intval($_POST['retroactivo'] ?? 0);
                if ($intTipo == 1 || $intRetroactivo == 1) {
                    $request = $this->novedad->selectNovedades($intRetroactivo);
                } else {
                    $request = $this->model->selectLiquidaciones();
                }
                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    /**
     * Guarda lo que calcula el servidor. Del navegador solo toma los aportes
     * digitados a mano, que quedan en auditoría.
     */
    public function save()
    {
        if (checkPermiso("w", "gestion-humana/procesos/nomina/menu")) {
            $intConsecutivo = intval($_POST['consecutivo'] ?? 0);
            $intTipo = intval($_POST['tipo_pago']) === 2 ? 2 : 1;
            $arrDigitadas = json_decode($_POST['data'], true) ?: [];
            try {
                $arrResponse = empty($arrDigitadas) ? ["status" => false,"msg" => "Error de datos"]
                    : ($intConsecutivo == 0 ? $this->crearLiquidacion($intTipo, $arrDigitadas) : $this->editarLiquidacion($intConsecutivo, $arrDigitadas));
            } catch (InvalidLiquidacion|SinVariablesGenerales $error) {
                $arrResponse = ["status" => false,"msg" => $error->getMessage()];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    private function crearLiquidacion(int $intTipo, array $arrDigitadas): array
    {
        $strFecha = strClean($_POST['fecha']);
        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $strFecha);
        if ($fecha === false) {
            throw InvalidLiquidacion::fecha();
        }
        $intRetroactivo = $intTipo == 1 ? intval($_POST['retroactivo'] ?? 0) : 0;
        $arrLiquidaciones = [];
        if ($intTipo == 1) {
            $intIdNovedad = intval(json_decode($_POST['novedad'], true)['id'] ?? 0);
            $arrNovedad = array_first(array_filter($this->novedad->selectNovedades($intRetroactivo), fn ($e) => $e['id'] == $intIdNovedad)) ?? throw InvalidLiquidacion::noDisponible();
            $intMes = intval($arrNovedad['mes']);
            $intVigencia = intval($arrNovedad['vigencia']);
            $strDescripcion = ($intRetroactivo ? "Retroactivos - " : "").$arrNovedad['descripcion'];
            $arrCalculo = $this->getPago($intIdNovedad, $intRetroactivo);
        } else {
            $arrLiquidaciones = $this->getDisponibles(json_decode($_POST['liquidaciones'], true) ?: []);
            $intIdNovedad = 0;
            $intMes = intval($fecha->format("n"));
            $intVigencia = intval($fecha->format("Y"));
            $strDescripcion = "Planilla para pagos ".implode(",", array_column($arrLiquidaciones, "id"));
            $arrCalculo = $this->getPlanilla($arrLiquidaciones);
        }
        $ajustes = AjustesManuales::aplicar($arrCalculo['liquidacion'], $arrDigitadas, $intTipo == 2);

        return $this->guardar("Crear", $strDescripcion, $ajustes, $intTipo, function () use ($strFecha, $intMes, $intVigencia, $intIdNovedad, $strDescripcion, $intRetroactivo, $intTipo, $arrLiquidaciones, $arrCalculo, $ajustes): int {
            $id = $this->model->insertLiquidacion($strFecha, $intMes, $intVigencia, $intIdNovedad, $strDescripcion, $intRetroactivo, $intTipo, $arrLiquidaciones);
            $this->model->insertLiquidacionDet($id, $ajustes->filas, $arrCalculo['descuentos'], $arrCalculo['retenciones'], $intTipo);

            return $id;
        }) + ["msg" => "Datos guardados correctamente."];
    }

    private function editarLiquidacion(int $intConsecutivo, array $arrDigitadas): array
    {
        $arrGuardada = $this->model->selectLiquidacion($intConsecutivo);
        if (empty($arrGuardada) || $arrGuardada['estado'] != "S" || $arrGuardada['solicitud'] != "" || ($arrGuardada['tipo'] == 1 && $arrGuardada['planilla'])) {
            throw InvalidLiquidacion::cerrada();
        }
        $intTipo = intval($arrGuardada['tipo']);
        $arrFilas = $this->model->ordenarLiquidacion($arrGuardada)['data']['detalle']['liquidacion'];
        $ajustes = AjustesManuales::aplicar($arrFilas, $arrDigitadas, $intTipo == 2);

        $arrResponse = $this->guardar("Editar", $arrGuardada['descripcion'], $ajustes, $intTipo, function () use ($intConsecutivo, $intTipo, $ajustes): int {
            $this->model->updateLiquidacionDet($intConsecutivo, $ajustes->filas, $intTipo);

            return $intConsecutivo;
        });
        unset($arrResponse['id']);

        return $arrResponse + ["msg" => "Datos guardados correctamente."];
    }

    /** @param  \Closure(): int  $escribir  devuelve el número de la liquidación */
    private function guardar(string $strAccion, string $strDescripcion, AjustesManuales $ajustes, int $intTipo, \Closure $escribir): array
    {
        $this->model->beginTransaction();
        try {
            $id = $escribir();
            $detalle = new AuditDetail([
                'Liquidación' => $id.' - '.$strDescripcion,
                'Empleados' => (string) count(array_unique(array_column($ajustes->filas, 'documento'))),
                ($intTipo == 2 ? 'Aportes de la entidad' : 'Neto a pagar') => $ajustes->suma('valor_neto'),
                'Valores digitados' => $ajustes->cambios === [] ? 'Ninguno' : (string) count($ajustes->cambios),
            ], $ajustes->cambios === [] ? [] : AjustesManuales::COLUMNAS, $ajustes->cambios);
            insertAuditoria("hum_auditoria", "hum_funciones_id", 4, $strAccion, (string) $id, "Liquidaciones de nomina", "hum_funciones", json_decode($detalle->toJson(), true));
            $this->model->commit();

            return ["status" => true,"id" => $id];
        } catch (\Throwable $error) {
            $this->model->rollback();
            error_log((string) $error);

            return ["status" => false,"msg" => "No se ha podido guardar, inténte de nuevo."];
        }
    }

    public function getEdit()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intId = intval($_POST['codigo']);
            $intTipo = intval($_POST['tipo']);
            $request = $this->model->selectLiquidacion($intId);
            if (!empty($request)) {
                $arrResponse = $this->model->ordenarLiquidacion($request);
                $arrResponse['consecutivos'] = $this->model->selectConsecutivos($intTipo);
                $arrResponse['normas'] = $this->getNormas($intTipo, (int) $request['retroactivo']);
            } else {
                $consecutivo = $this->model->selectConsecutivos($intTipo);
                $consecutivo = $consecutivo[count(is_countable($consecutivo) ? $consecutivo : (array) $consecutivo) - 1]['id'];
                $arrResponse = ["status" => false,"consecutivo" => $consecutivo];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getSearch()
    {
        if (checkPermiso("w", "gestion-humana/procesos/nomina/menu")) {
            if ($_POST) {
                $intTipo = intval($_POST['tipo']);
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $request = $this->model->selectLiquidacionesSearch($intPaginas, $intPaginaNow, $strFechaInicial, $strFechaFinal, $strCodigo, $intTipo);
                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function changeData()
    {
        if (checkPermiso("d", "gestion-humana/procesos/nomina/menu")) {
            $id = intval($_POST['id']);
            $intModo = intval($_POST['modo']);
            $intTipo = intval($_POST['tipo']);
            $request = $this->model->updateLiquidacion($id, $intModo, $intTipo);
            if ($request == 1) {
                insertAuditoria("hum_auditoria", "hum_funciones_id", 4, "Anular", $id, "Liquidaciones de nomina", "hum_funciones");
                $arrResponse = ["status" => true,"msg" => $intModo ? "Liquidacion eliminada con éxito" : "Liquidación anulada con éxito"];
            } elseif ($request == "existe") {
                $arrResponse = ["status" => false,"msg" => "La liquidación ya tiene solicitud de cdp, deberá anularlo."];
            } else {
                $arrResponse = ["status" => false,"msg" => "Ha ocurrido un error, inténtelo de nuevo."];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getSelectNov()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            if ($_POST) {
                $intTipo = intval($_POST['tipo']);
                $intCodigo = intval($_POST['codigo']);
                $intRetroactivo = intval($_POST['retroactivo'] ?? 0);
                $arrLiquidaciones = json_decode($_POST['liquidaciones'], true);
                try {
                    $arrData = empty($arrLiquidaciones) ? $this->getPago($intCodigo, $intRetroactivo) : $this->getPlanilla($this->getDisponibles($arrLiquidaciones));
                    $arrData['normas'] = $this->getNormas($intTipo, $intRetroactivo);
                    $arrData['avisos'] = $intRetroactivo ? $this->getAvisos($intCodigo, $arrData['liquidacion']) : [];
                } catch (InvalidLiquidacion|SinVariablesGenerales $error) {
                    $arrData = ["status" => false,"msg" => $error->getMessage()];
                }
                echo json_encode($arrData, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    private function getPago(int $intCodigo, int $intRetroactivo): array
    {
        $arrNovedades = $this->novedad->selectNovedad($intCodigo, $intRetroactivo);
        if ($intRetroactivo && empty($arrNovedades)) {
            throw InvalidLiquidacion::sinDiferencias();
        }

        return $this->calculo->getOrdenar($this->calculo->getNovedadesCalculadas($arrNovedades));
    }

    /**
     * Los retroactivos que ya se escribieron a mano a esos empleados.
     *
     * @param  list<array<string, mixed>>  $arrLiquidacion
     * @return list<string>
     */
    private function getAvisos(int $intCodigo, array $arrLiquidacion): array
    {
        $db = Database::connection();
        $intVigencia = (int) $db->table('hum_novedadespagos_cab')->where('id', $intCodigo)->value('vigencia');
        $arrVariables = array_values(Retroactivo::variables((new ParametrosNominaRepository($db))->actuales()));

        return (new RetroactivoRepository($db))->avisos($intVigencia, $arrVariables, array_values(array_unique(array_map(intval(...), array_column($arrLiquidacion, 'id')))));
    }

    /**
     * Las escogidas, leídas otra vez: las que siguen activas y sin planilla.
     *
     * @throws InvalidLiquidacion si alguna ya no lo está
     */
    private function getDisponibles(array $arrEscogidas): array
    {
        $arrIds = array_unique(array_map(intval(...), array_column($arrEscogidas, "id")));
        $arrDisponibles = array_values(array_filter($this->model->selectLiquidaciones(), fn ($e) => in_array((int) $e['id'], $arrIds, true)));

        return $arrIds !== [] && count($arrDisponibles) === count($arrIds) ? $arrDisponibles : throw InvalidLiquidacion::noDisponible();
    }

    private function getPlanilla(array $arrLiquidaciones): array
    {
        $arrPersonas = [];
        foreach ($arrLiquidaciones as $cab) {
            $arrPersonas[(int) $cab['id']] = $this->novedad->selectNovedad((int) $cab['novedad_id'], (int) $cab['retroactivo'], (int) $cab['id']);
        }
        $arrData = $this->calculo->getOrdenar($this->calculo->getNovedadesCalculadas(Planilla::unir($arrPersonas)));
        $arrFilas = Planilla::filas(
            array_values(array_filter($arrData['liquidacion'], fn ($e) => $e['type'] != "total")),
            function (array $det): array {
                $pago = $this->model->selectPagoEmpleado($det['liquidacion_id'], $det['documento'], $det['tipo_pago'], $det['nombre']) ?: [];

                return [
                    'salud' => (float) ($pago['valor_salud_empleado'] ?? 0),
                    'pension' => (float) ($pago['valor_pension_empleado'] ?? 0),
                    'fondo' => (float) ($pago['valor_fondo'] ?? 0),
                ];
            }
        );
        foreach ($arrFilas as &$fila) {
            foreach ($fila['type'] == "total" ? [] : self::EDITABLES as $campo) {
                $fila[$campo.'_formato'] = formatNum($fila[$campo]);
            }
        }

        return ["liquidacion" => $arrFilas,"descuentos" => [],"retenciones" => []];
    }

    /** Las del botón Norma; la planilla lleva además lo que paga solo la entidad. */
    private function getNormas(int $intTipo, int $intRetroactivo = 0): array
    {
        $conceptos = [ConceptoNorma::BaseCotizacion, ConceptoNorma::Salud, ConceptoNorma::Pension, ConceptoNorma::FondoSolidaridad, ConceptoNorma::RedondeoAportes];
        if ($intRetroactivo) {
            array_unshift($conceptos, ConceptoNorma::Retroactivos);
        }
        if ($intTipo === 2) {
            array_push($conceptos, ConceptoNorma::Arl, ConceptoNorma::Parafiscales);
        }

        return (new NormaRepository(Database::connection()))->catalogo(...$conceptos);
    }
}
