<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Liquidacion;

use App\Audit\AuditDetail;
use App\Database;
use App\Http\Controllers\Controller;
use Modules\GestionHumana\Liquidacion\AjustesManuales;
use Modules\GestionHumana\Liquidacion\CalculoLiquidacion;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\GestionHumana\Liquidacion\PagosPreliquidacion;
use Modules\GestionHumana\Liquidacion\Planilla;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\Pago\PagoReader;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;

/** La planilla de aportes. El pago de empleados es PagosController. */
class LiquidacionController extends Controller
{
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

    public function excel(string $id = '')
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intId = intval($id);

            $request = $this->model->selectLiquidacion($intId);
            $liquidacion = $this->model->ordenarLiquidacion($request);

            $data['liquidacion'] = $liquidacion;
            $data['modulo'] = "GESTIÓN HUMANA";
            $data['titulo_pagina'] = "PLANILLA";
            $data['nombre_archivo'] = "liquidacion_planilla_".random_int(0, mt_getrandmax()) * 1000;
            $this->view->getView($this, "planilla-excel", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function pdf(string $id = '')
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intId = intval($id);

            $request = $this->model->selectLiquidacion($intId);
            $liquidacion = $this->model->ordenarLiquidacion($request);

            $data['liquidacion'] = $liquidacion;
            $data['modulo'] = "GESTIÓN HUMANA";

            $data['titulo_pagina'] = "PLANILLA";
            $data['nombre_archivo'] = "liquidacion_planilla_".random_int(0, mt_getrandmax()) * 1000;
            $this->view->getView($this, "planilla-pdf", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function getData()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            if ($_POST) {
                $request = $this->model->selectLiquidaciones();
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
            $arrDigitadas = json_decode($_POST['data'], true) ?: [];
            try {
                $arrResponse = empty($arrDigitadas) ? ["status" => false,"msg" => "Error de datos"]
                    : ($intConsecutivo == 0 ? $this->crearLiquidacion($arrDigitadas) : $this->editarLiquidacion($intConsecutivo, $arrDigitadas));
            } catch (InvalidLiquidacion|SinVariablesGenerales $error) {
                $arrResponse = ["status" => false,"msg" => $error->getMessage()];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    private function crearLiquidacion(array $arrDigitadas): array
    {
        $strFecha = strClean($_POST['fecha']);
        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $strFecha);
        if ($fecha === false) {
            throw InvalidLiquidacion::fecha();
        }
        $arrLiquidaciones = $this->getDisponibles(json_decode($_POST['liquidaciones'], true) ?: []);
        $strDescripcion = "Planilla para pagos ".implode(",", array_column($arrLiquidaciones, "id"));
        $ajustes = AjustesManuales::aplicar($this->getPlanilla($arrLiquidaciones)['liquidacion'], $arrDigitadas, true);

        return $this->guardar("Crear", $strDescripcion, $ajustes, function () use ($strFecha, $fecha, $strDescripcion, $arrLiquidaciones, $ajustes): int {
            $id = $this->model->insertLiquidacion($strFecha, (int) $fecha->format("n"), (int) $fecha->format("Y"), $strDescripcion, $arrLiquidaciones);
            $this->model->insertLiquidacionDet($id, $ajustes->filas);

            return $id;
        }) + ["msg" => "Datos guardados correctamente."];
    }

    private function editarLiquidacion(int $intConsecutivo, array $arrDigitadas): array
    {
        $arrGuardada = $this->model->selectLiquidacion($intConsecutivo);
        if (empty($arrGuardada) || $arrGuardada['tipo'] != 2 || $arrGuardada['estado'] != "S" || $arrGuardada['solicitud'] != "") {
            throw InvalidLiquidacion::cerrada();
        }
        $arrFilas = $this->model->ordenarLiquidacion($arrGuardada)['data']['detalle']['liquidacion'];
        $ajustes = AjustesManuales::aplicar($arrFilas, $arrDigitadas, true);

        $arrResponse = $this->guardar("Editar", $arrGuardada['descripcion'], $ajustes, function () use ($intConsecutivo, $ajustes): int {
            $this->model->updateLiquidacionDet($intConsecutivo, $ajustes->filas);

            return $intConsecutivo;
        });
        unset($arrResponse['id']);

        return $arrResponse + ["msg" => "Datos guardados correctamente."];
    }

    /** @param  \Closure(): int  $escribir  devuelve el número de la liquidación */
    private function guardar(string $strAccion, string $strDescripcion, AjustesManuales $ajustes, \Closure $escribir): array
    {
        $this->model->beginTransaction();
        try {
            $id = $escribir();
            $detalle = new AuditDetail([
                'Liquidación' => $id.' - '.$strDescripcion,
                'Empleados' => (string) count(array_unique(array_column($ajustes->filas, 'documento'))),
                'Aportes de la entidad' => $ajustes->suma('valor_neto'),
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
                $arrResponse['normas'] = $this->getNormas();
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
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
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
            $request = $this->model->updateLiquidacion($id, $intModo);
            if ($request == 1) {
                insertAuditoria("hum_auditoria", "hum_funciones_id", 4, "Anular", $id, "Liquidaciones de nomina", "hum_funciones");
                $arrResponse = ["status" => true,"msg" => $intModo ? "Liquidacion eliminada con éxito" : "Liquidación anulada con éxito"];
            } elseif ($request == "existe") {
                $arrResponse = ["status" => false,"msg" => "La planilla no existe o ya tiene solicitud de cdp, deberá anularlo."];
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
                try {
                    $arrData = $this->getPlanilla($this->getDisponibles(json_decode($_POST['liquidaciones'], true) ?: []));
                    $arrData['normas'] = $this->getNormas();
                } catch (InvalidLiquidacion|SinVariablesGenerales $error) {
                    $arrData = ["status" => false,"msg" => $error->getMessage()];
                }
                echo json_encode($arrData, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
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
        $db = Database::connection();
        $arrPersonas = [];
        foreach ($arrLiquidaciones as $cab) {
            $arrPersonas[(int) $cab['id']] = (new PagosPreliquidacion($db))->personas((int) $cab['novedad_id'], (bool) $cab['retroactivo'], $cab['retroactivo'] ? (int) $cab['id'] : null);
        }
        $pagos = new PagoReader($db);
        $arrFilas = Planilla::filas(
            CalculoLiquidacion::filas((new CalculoLiquidacion($db))->de(Planilla::unir($arrPersonas))),
            fn (array $det): array => $pagos->descontado((int) $det['liquidacion_id'], (string) $det['documento'], (string) $det['tipo_pago'], (string) $det['nombre'])
        );
        foreach ($arrFilas as &$fila) {
            foreach ($fila['type'] == "total" ? [] : self::EDITABLES as $campo) {
                $fila[$campo.'_formato'] = formatNum($fila[$campo]);
            }
        }

        return ["liquidacion" => $arrFilas,"descuentos" => [],"retenciones" => []];
    }

    /** Las del botón Norma. */
    private function getNormas(): array
    {
        return (new NormaRepository(Database::connection()))->catalogo(
            ConceptoNorma::BaseCotizacion,
            ConceptoNorma::Salud,
            ConceptoNorma::Pension,
            ConceptoNorma::FondoSolidaridad,
            ConceptoNorma::RedondeoAportes,
            ConceptoNorma::Arl,
            ConceptoNorma::Parafiscales,
        );
    }
}
