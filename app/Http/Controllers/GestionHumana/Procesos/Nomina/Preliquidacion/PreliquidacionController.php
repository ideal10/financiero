<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Preliquidacion;

use App\Database;
use App\Http\Controllers\Controller;
use HelperNomina;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\Novedad\NovedadNomina;
use Modules\GestionHumana\Preliquidacion\HorasPreliquidacion;
use Modules\GestionHumana\Preliquidacion\InvalidHoras;
use Modules\GestionHumana\Preliquidacion\PagoHoras;
use Modules\GestionHumana\Preliquidacion\TipoHora;
use Modules\GestionHumana\Prestacion\InvalidPrestacion;
use Modules\GestionHumana\Prestacion\Prestacion;
use Modules\GestionHumana\Prestacion\PrestacionesPreliquidacion;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;

class PreliquidacionController extends Controller
{
    /** Hasta un peso por clase de hora: antes se quitaban los decimales y ahora se redondean. */
    private const int REDONDEO = 7;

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
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/preliquidacion/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/preliquidacion/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/menu"],
            ];
            $data['titulo_pagina'] = "Preliquidación";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "hum";
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Nomina/preliquidacion.js";
            $this->view->getView($this, "preliquidacion-buscar", $data);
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
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/preliquidacion/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/preliquidacion/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/preliquidacion/buscar"],
            ];
            $data['titulo_pagina'] = "Preliquidación";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "hum";
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Nomina/preliquidacion.js";
            $this->view->getView($this, "preliquidacion-crear", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $id = '')
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intId = $id;
            $request = $this->model->selectEdit($intId);
            $btnGuardar = false;
            if ($request['estado'] == "S" && $request['prenomina'] == 0 && checkPermiso("u")) {
                $btnGuardar = true;
            } elseif ($request['prenomina'] > 0) {
                $btnGuardar = false;
            }
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/preliquidacion/crear"],
                "guardar" => ["mostrar" => $btnGuardar,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/preliquidacion/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/preliquidacion/ver/$intId"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/preliquidacion/buscar"],
            ];
            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Preliquidación";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "hum";
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Nomina/preliquidacion.js";
            $this->view->getView($this, "preliquidacion-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function getData()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $this->exigirActualizada();
            $intMes = intval($_POST['mes']);
            $intAnio = intval($_POST['anio']);
            try {
                $arrResponse = [
                    "status" => true,
                    "generales" => HelperNomina::getVariablesGenerales($intAnio),
                    "meses" => $this->model->selectMeses($intAnio),
                    "contratos" => $this->model->selectContratos($intAnio, $intMes),
                    "hora" => $this->horas($intAnio, intval($_POST['consecutivo'] ?? 0)),
                    "variables" => $this->model->selectVariablesPago(),
                    "prestaciones" => $this->prestaciones($intAnio, $intMes, intval($_POST['consecutivo'] ?? 0)),
                    "factores" => TipoHora::factores(),
                    "normas" => $this->normas()
                ];
            } catch (SinVariablesGenerales $error) {
                $arrResponse = ["status" => false,"msg" => $error->getMessage()];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    /** Los días de novedades de cada contrato y sus prestaciones, sin tocar los pagos ya agregados en la pantalla. */
    public function getNovedades()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $this->exigirActualizada();
            $intMes = intval($_POST['mes']);
            $intAnio = intval($_POST['anio']);
            try {
                $arrResponse = [
                    "status" => true,
                    "contratos" => $this->model->selectContratos($intAnio, $intMes),
                    "prestaciones" => $this->prestaciones($intAnio, $intMes, intval($_POST['consecutivo'] ?? 0))
                ];
            } catch (SinVariablesGenerales $error) {
                $arrResponse = ["status" => false,"msg" => $error->getMessage()];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function save()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $this->exigirActualizada();
            $arrData = json_decode($_POST['data'], true);
            if (empty($_POST['anio']) || empty($_POST['mes']) || empty($arrData) || empty($_POST['descripcion'])) {
                $arrResponse = ["status" => false,"msg" => "Error de datos"];
            } elseif (($strFalta = $this->sinVariables(intval($_POST['anio']), intval($_POST['consecutivo']))) !== null) {
                $arrResponse = ["status" => false,"msg" => $strFalta];
            } elseif (($intHoras = $this->horas(intval($_POST['anio']), intval($_POST['consecutivo']))) !== intval($_POST['horas'] ?? 0)) {
                // Los valores vienen calculados de la pantalla: con otras horas no se guardan.
                $arrResponse = ["status" => false,"msg" => "Las horas mensuales son {$intHoras} y los pagos se calcularon con otras. Presione Preparar y vuelva a generarlos."];
            } elseif (($strError = $this->calcularHoras($arrData, $intHoras) ?? $this->revisarPrestaciones($arrData)) !== null) {
                $arrResponse = ["status" => false,"msg" => $strError];
            } else {
                $strFecha = strClean($_POST['fecha']);
                $intMes = intval($_POST['mes']);
                $intAnio = intval($_POST['anio']);
                $intConsecutivo = intval($_POST['consecutivo']);
                $strDescripcion = replaceChar(strClean($_POST['descripcion']));
                $opcion = "";
                $request = 0;
                $arrAntes = $intConsecutivo == 0 ? null : NovedadNomina::Preliquidacion->foto(Database::connection(), $intConsecutivo);
                if ($intConsecutivo == 0) {
                    if (checkPermiso("w")) {
                        $opcion = 1;
                        $request = $this->model->insertData($strFecha, $intMes, $intAnio, $strDescripcion, $intHoras);
                        $id = $request;
                    }
                } else {
                    if (checkPermiso("u")) {
                        $opcion = 2;
                        $id = $intConsecutivo;
                        $request = $this->model->updateData($intConsecutivo, $strFecha, $intMes, $intAnio, $strDescripcion, $intHoras);
                    }
                }
                if (!($request > 0)) {
                    $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, inténte de nuevo."];
                } else {
                    $this->model->insertDet($id, $strDescripcion, $arrData);
                    if ($opcion == 1) {
                        insertAuditoria("hum_auditoria", "hum_funciones_id", 2, "Crear", $request, "Preliquidaciones de nomina", "hum_funciones", $this->detalle($id));
                        $arrResponse = ["status" => true,"msg" => "Datos guardados correctamente.","id" => $request];
                    } else {
                        insertAuditoria("hum_auditoria", "hum_funciones_id", 2, "Editar", $intConsecutivo, "Preliquidaciones de nomina", "hum_funciones", $this->detalle($id, $arrAntes));
                        $arrResponse = ["status" => true,"msg" => "Datos actualizados correctamente."];
                    }
                }
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getEdit()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $this->exigirActualizada();
            $intId = intval($_POST['codigo']);
            $request = $this->model->selectEdit($intId);
            if (empty($request)) {
                $arrResponse = ["status" => false,"consecutivo" => searchConsec("hum_novedadespagos_cab ", "id") - 1];
            } else {
                $intMes = $request['mes'];
                $intAnio = $request['vigencia'];
                $arrMeses = $this->model->selectMeses((int) $intAnio);
                //$intDiasMes = array_values(array_filter($arrMeses,function($e) use($request){return $request['mes'] == $e['id'];}))[0]['dias'];
                $strAviso = $this->sinVariables((int) $intAnio, $intId);
                $arrGenerales = $strAviso === null ? HelperNomina::getVariablesGenerales((int) $intAnio) : null;
                try {
                    $horaMensual = $this->horas((int) $intAnio, $intId);
                } catch (SinVariablesGenerales) {
                    $horaMensual = 0;
                }
                $calcularHora = static fn ($salario) => $horaMensual > 0 ? round($salario / $horaMensual) : 0;
                $arrDet = $request['novedad_pago'];
                $arrDetExtras = $request['novedad_extra'];
                $arrDetSueldo = array_values(is_array($arrDet) ? array_filter($arrDet, fn ($e) => $e['tipo'] == "01") : []);
                $esOtroRecargo = false;
                $arrVariables = $this->model->selectVariablesPago();
                $totalVariables = count(is_countable($arrVariables) ? $arrVariables : (array) $arrVariables);
                $arrContratos = $this->model->selectContratos($intAnio, $intMes);
                unset($request['novedad_pago'],$request['novedad_extra']);
                for ($i = 0; $i < $totalVariables ; $i++) {
                    $e = $arrVariables[$i];
                    $detalle = [];
                    if ($e['codigo'] == "01") {
                        $totalDetVar = count($arrDetSueldo);
                        for ($j = 0; $j < $totalDetVar; $j++) {
                            $sueldo = $arrDetSueldo[$j];
                            $contrato = array_first(is_array($arrContratos) ? array_filter(
                                $arrContratos,
                                fn ($co) => $co['codigo'] == $sueldo['idfun'] || $co['tercero'] == $sueldo['documento']
                            ) : []);
                            array_push($detalle, [
                                "transporte" => 0,
                                "alimentacion" => 0,
                                "dias" => $sueldo['dias'],
                                "dias_laborados" => $sueldo['dias_laborados'],
                                "dias_vacaciones" => $sueldo['dias_vacaciones'],
                                "dias_incapacidad" => $sueldo['dias_incapacidad'],
                                "dias_original" => $contrato['dias'],
                                "valor_dias" => $sueldo['valord'] > 0 ? $sueldo['valord'] : 0,
                                "codigo" => $contrato['codigo'],
                                "nombre" => $contrato['nombre'],
                                "documento" => $contrato['tercero'],
                                "salario" => $sueldo['valorb'],
                                "salario_formateado" => formatNum($sueldo['valorb'], 0, ',', '.'),
                                "valor_hora_formateado" => formatNum($calcularHora($sueldo['valorb']), 0, ',', '.'),
                                "valor_hora" => $calcularHora($sueldo['valorb']),
                                "valor_otros" => 0,
                                "valor_otros_formateado" => formatNum(0),
                                "ordinaria_diurna" => 0,
                                "ordinaria_nocturna" => 0,
                                "dominical_diurna" => 0,
                                "dominical_nocturna" => 0,
                                "recargo_nocturno" => 0,
                                "recargo_dominical_diurno" => 0,
                                "recargo_dominical_nocturno" => 0,
                                "valor_ordinaria_diurna" => 0,
                                "valor_ordinaria_nocturna" => 0,
                                "valor_dominical_diurna" => 0,
                                "valor_dominical_nocturna" => 0,
                                "valor_recargo_nocturno" => 0,
                                "valor_recargo_dominical_diurno" => 0,
                                "valor_recargo_dominical_nocturno" => 0,
                                "valor_formateado_ordinaria_diurna" => formatNum(0),
                                "valor_formateado_ordinaria_nocturna" => formatNum(0),
                                "valor_formateado_dominical_diurna" => formatNum(0),
                                "valor_formateado_dominical_nocturna" => formatNum(0),
                                "valor_formateado_recargo_nocturno" => formatNum(0),
                                "valor_formateado_recargo_dominical_diurno" => formatNum(0),
                                "valor_formateado_recargo_dominical_nocturno" => formatNum(0),
                                "total_extra" => 0,
                                "total_recargo" => 0,
                                "total" => 0,
                                "total_extra_formateado" => 0,
                                "total_recargo_formateado" => 0,
                                "total_formateado" => 0,
                                "is_checked_salud_empleado" => $sueldo['pse'] == "S" ? 1 : 0,
                                "is_checked_salud_empresa" => $sueldo['psr'] == "S" ? 1 : 0,
                                "is_checked_pension_empleado" => $sueldo['ppe'] == "S" ? 1 : 0,
                                "is_checked_pension_empresa" => $sueldo['ppr'] == "S" ? 1 : 0,
                                "is_checked_arl" => $sueldo['parl'] == "S" ? 1 : 0,
                                "is_checked_ccf" => $sueldo['pccf'] == "S" ? 1 : 0,
                                "is_checked_icbf" => $sueldo['picbf'] == "S" ? 1 : 0,
                                "is_checked_sena" => $sueldo['psena'] == "S" ? 1 : 0,
                                "is_checked_inst_tecnico" => $sueldo['pitec'] == "S" ? 1 : 0,
                                "is_checked_esap" => $sueldo['pesap'] == "S" ? 1 : 0,
                            ]);
                        }
                    } elseif ($e['codigo'] == "02") {
                        $totalDetVar = count(is_countable($arrDetExtras) ? $arrDetExtras : (array) $arrDetExtras);
                        for ($j = 0; $j < $totalDetVar; $j++) {
                            $extra = $arrDetExtras[$j];
                            $contrato = array_first(is_array($arrContratos) ? array_filter($arrContratos, fn ($co) => $co['codigo'] == $extra['contrato_id']) : []);
                            $pago = PagoHoras::fromRow($extra, $horaMensual);
                            $esOtroRecargo = $esOtroRecargo || abs($pago->total() - $extra['total']) > self::REDONDEO;
                            array_push($detalle, [
                                "transporte" => 0,
                                "alimentacion" => 0,
                                "dias" => $contrato['dias'],
                                "dias_original" => $contrato['dias'],
                                "valor_dias" => round(($extra['salario'] / $contrato['dias']) * $contrato['dias']),
                                "codigo" => $contrato['codigo'],
                                "nombre" => $contrato['nombre'],
                                "documento" => $contrato['tercero'],
                                "salario" => $extra['salario'],
                                "salario_formateado" => formatNum($extra['salario'], 0, ',', '.'),
                                "valor_hora_formateado" => formatNum($pago->valorHora, 0, ',', '.'),
                                "valor_hora" => $pago->valorHora,
                                "valor_otros" => 0,
                                "valor_otros_formateado" => formatNum(0),
                                "ordinaria_diurna" => $extra['ord_diurna'],
                                "ordinaria_nocturna" => $extra['ord_nocturna'],
                                "dominical_diurna" => $extra['dom_diurna'],
                                "dominical_nocturna" => $extra['dom_nocturna'],
                                "recargo_nocturno" => $extra['rec_nocturna'],
                                "recargo_dominical_diurno" => $extra['rec_dom_diurna'],
                                "recargo_dominical_nocturno" => $extra['rec_dom_nocturna'],
                                "valor_ordinaria_diurna" => $pago->valores['ordinaria_diurna'],
                                "valor_ordinaria_nocturna" => $pago->valores['ordinaria_nocturna'],
                                "valor_dominical_diurna" => $pago->valores['dominical_diurna'],
                                "valor_dominical_nocturna" => $pago->valores['dominical_nocturna'],
                                "valor_recargo_nocturno" => $pago->valores['recargo_nocturno'],
                                "valor_recargo_dominical_diurno" => $pago->valores['recargo_dominical_diurno'],
                                "valor_recargo_dominical_nocturno" => $pago->valores['recargo_dominical_nocturno'],
                                "valor_formateado_ordinaria_diurna" => formatNum($pago->valores['ordinaria_diurna'], 0, ',', '.'),
                                "valor_formateado_ordinaria_nocturna" => formatNum($pago->valores['ordinaria_nocturna'], 0, ',', '.'),
                                "valor_formateado_dominical_diurna" => formatNum($pago->valores['dominical_diurna'], 0, ',', '.'),
                                "valor_formateado_dominical_nocturna" => formatNum($pago->valores['dominical_nocturna'], 0, ',', '.'),
                                "valor_formateado_recargo_nocturno" => formatNum($pago->valores['recargo_nocturno'], 0, ',', '.'),
                                "valor_formateado_recargo_dominical_diurno" => formatNum($pago->valores['recargo_dominical_diurno'], 0, ',', '.'),
                                "valor_formateado_recargo_dominical_nocturno" => formatNum($pago->valores['recargo_dominical_nocturno'], 0, ',', '.'),
                                "total_extra" => $extra['total_extra'],
                                "total_recargo" => $extra['total_recargo'],
                                "total" => $extra['total'],
                                "total_extra_formateado" => formatNum($extra['total_extra'], 0, ',', '.'),
                                "total_recargo_formateado" => formatNum($extra['total_recargo'], 0, ',', '.'),
                                "total_formateado" => formatNum($extra['total'], 0, ',', '.'),
                                "is_checked_salud_empleado" => $extra['pse'] == "S" ? 1 : 0,
                                "is_checked_salud_empresa" => $extra['psr'] == "S" ? 1 : 0,
                                "is_checked_pension_empleado" => $extra['ppe'] == "S" ? 1 : 0,
                                "is_checked_pension_empresa" => $extra['ppr'] == "S" ? 1 : 0,
                                "is_checked_arl" => $extra['parl'] == "S" ? 1 : 0,
                                "is_checked_ccf" => $extra['pccf'] == "S" ? 1 : 0,
                                "is_checked_icbf" => $extra['picbf'] == "S" ? 1 : 0,
                                "is_checked_sena" => $extra['psena'] == "S" ? 1 : 0,
                                "is_checked_inst_tecnico" => $extra['pitec'] == "S" ? 1 : 0,
                                "is_checked_esap" => $extra['pesap'] == "S" ? 1 : 0,
                            ]);
                        }
                    } else {
                        $arrDetOtros = array_values(is_array($arrDet) ? array_filter($arrDet, fn ($ot) => $ot['tipo'] == $e['codigo']) : []);
                        $totalDetVar = count($arrDetOtros);
                        for ($j = 0; $j < $totalDetVar; $j++) {
                            $sueldo = $arrDetOtros[$j];
                            $contrato = array_first(is_array($arrContratos) ? array_filter(
                                $arrContratos,
                                fn ($co) => $co['codigo'] == $sueldo['idfun'] || $co['tercero'] == $sueldo['documento']
                            ) : []);
                            $transporte = $e['codigo'] == "05" ? $sueldo['valord'] : 0;
                            $alimentacion = $e['codigo'] == "04" ? $sueldo['valord'] : 0;
                            array_push($detalle, [
                                "transporte" => $transporte,
                                "alimentacion" => $alimentacion,
                                "dias" => $sueldo['dias'],
                                "dias_original" => $contrato['dias'],
                                "dias_laborados" => $sueldo['dias_laborados'],
                                "dias_vacaciones" => $sueldo['dias_vacaciones'],
                                "dias_incapacidad" => $sueldo['dias_incapacidad'],
                                "valor_dias" => $contrato['dias'] > 0 ? round(($sueldo['valorb'] / $contrato['dias']) * $sueldo['dias']) : 0,
                                "codigo" => $contrato['codigo'],
                                "nombre" => $contrato['nombre'],
                                "documento" => $contrato['tercero'],
                                "salario" => $sueldo['valorb'],
                                "salario_formateado" => formatNum($sueldo['valorb'], 0, ',', '.'),
                                "valor_hora_formateado" => formatNum($calcularHora($sueldo['valorb']), 0, ',', '.'),
                                "valor_hora" => $calcularHora($sueldo['valorb']),
                                "valor_otros" => $sueldo['valord'],
                                "valor_otros_formateado" => formatNum($sueldo['valord'], 0, ',', '.'),
                                "valor_calculado" => $sueldo['valor_calculado'],
                                "calculo" => $sueldo['calculo'],
                                "motivo" => $sueldo['motivo'],
                                "ordinaria_diurna" => 0,
                                "ordinaria_nocturna" => 0,
                                "dominical_diurna" => 0,
                                "dominical_nocturna" => 0,
                                "recargo_nocturno" => 0,
                                "recargo_dominical_diurno" => 0,
                                "recargo_dominical_nocturno" => 0,
                                "valor_ordinaria_diurna" => 0,
                                "valor_ordinaria_nocturna" => 0,
                                "valor_dominical_diurna" => 0,
                                "valor_dominical_nocturna" => 0,
                                "valor_recargo_nocturno" => 0,
                                "valor_recargo_dominical_diurno" => 0,
                                "valor_recargo_dominical_nocturno" => 0,
                                "valor_formateado_ordinaria_diurna" => formatNum(0),
                                "valor_formateado_ordinaria_nocturna" => formatNum(0),
                                "valor_formateado_dominical_diurna" => formatNum(0),
                                "valor_formateado_dominical_nocturna" => formatNum(0),
                                "valor_formateado_recargo_nocturno" => formatNum(0),
                                "valor_formateado_recargo_dominical_diurno" => formatNum(0),
                                "valor_formateado_recargo_dominical_nocturno" => formatNum(0),
                                "total_extra" => 0,
                                "total_recargo" => 0,
                                "total" => 0,
                                "total_extra_formateado" => 0,
                                "total_recargo_formateado" => 0,
                                "total_formateado" => 0,
                                "is_checked_salud_empleado" => $sueldo['pse'] == "S" ? 1 : 0,
                                "is_checked_salud_empresa" => $sueldo['psr'] == "S" ? 1 : 0,
                                "is_checked_pension_empleado" => $sueldo['ppe'] == "S" ? 1 : 0,
                                "is_checked_pension_empresa" => $sueldo['ppr'] == "S" ? 1 : 0,
                                "is_checked_arl" => $sueldo['parl'] == "S" ? 1 : 0,
                                "is_checked_ccf" => $sueldo['pccf'] == "S" ? 1 : 0,
                                "is_checked_icbf" => $sueldo['picbf'] == "S" ? 1 : 0,
                                "is_checked_sena" => $sueldo['psena'] == "S" ? 1 : 0,
                                "is_checked_inst_tecnico" => $sueldo['pitec'] == "S" ? 1 : 0,
                                "is_checked_esap" => $sueldo['pesap'] == "S" ? 1 : 0,
                            ]);
                        }
                    }
                    $arrVariables[$i]['is_checked_salud_empleado'] = count(array_filter($detalle, fn ($f) => $f['is_checked_salud_empleado'] == 1)) > 0 ? 1 : 0;
                    $arrVariables[$i]['is_checked_salud_empresa'] = count(array_filter($detalle, fn ($f) => $f['is_checked_salud_empresa'] == 1)) > 0 ? 1 : 0;
                    $arrVariables[$i]['is_checked_pension_empleado'] = count(array_filter($detalle, fn ($f) => $f['is_checked_pension_empleado'] == 1)) > 0 ? 1 : 0;
                    $arrVariables[$i]['is_checked_pension_empresa'] = count(array_filter($detalle, fn ($f) => $f['is_checked_pension_empresa'] == 1)) > 0 ? 1 : 0;
                    $arrVariables[$i]['is_checked_arl'] = count(array_filter($detalle, fn ($f) => $f['is_checked_arl'] == 1)) > 0 ? 1 : 0;
                    $arrVariables[$i]['is_checked_ccf'] = count(array_filter($detalle, fn ($f) => $f['is_checked_ccf'] == 1)) > 0 ? 1 : 0;
                    $arrVariables[$i]['is_checked_icbf'] = count(array_filter($detalle, fn ($f) => $f['is_checked_icbf'] == 1)) > 0 ? 1 : 0;
                    $arrVariables[$i]['is_checked_sena'] = count(array_filter($detalle, fn ($f) => $f['is_checked_sena'] == 1)) > 0 ? 1 : 0;
                    $arrVariables[$i]['is_checked_inst_tecnico'] = count(array_filter($detalle, fn ($f) => $f['is_checked_inst_tecnico'] == 1)) > 0 ? 1 : 0;
                    $arrVariables[$i]['is_checked_esap'] = count(array_filter($detalle, fn ($f) => $f['is_checked_esap'] == 1)) > 0 ? 1 : 0;
                    $arrVariables[$i]['detalle'] = $detalle;
                }
                $arrResponse = [
                    "status" => true,
                    "data" => $request,
                    "meses" => $arrMeses,
                    "contratos" => $arrContratos,
                    "hora" => $horaMensual,
                    "variables" => $arrVariables,
                    // Una liquidada o anulada muestra la cuenta con la que se guardó, no la de hoy.
                    "prestaciones" => $strAviso === null && $request['estado'] == "S" && $request['prenomina'] == 0 ? $this->prestaciones((int) $intAnio, (int) $intMes, $intId) : [],
                    "generales" => $arrGenerales,
                    "factores" => TipoHora::factores(),
                    "normas" => $this->normas(),
                    "aviso" => $strAviso ?? ($esOtroRecargo ? "Las horas extras se guardaron con otros recargos. Los totales son los guardados; si la vuelve a guardar, se calculan con los vigentes." : null),
                    "consecutivos" => getConsecutivos("hum_novedadespagos_cab", "id")
                ];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getSearch()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intPaginas = intval($_POST['paginas']);
            $intPaginaNow = intval($_POST['pagina']);
            $strFechaInicial = strClean($_POST['fecha_inicial']);
            $strFechaFinal = strClean($_POST['fecha_final']);
            $strCodigo = strClean($_POST['codigo']);
            $request = $this->model->selectSearch($intPaginas, $intPaginaNow, $strFechaInicial, $strFechaFinal, $strCodigo);
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function changeData()
    {
        if (checkPermiso("u", "gestion-humana/procesos/nomina/menu")) {
            $this->exigirActualizada();
            $id = intval($_POST['id']);
            $estado = $_POST['estado'];
            $arrAntes = NovedadNomina::Preliquidacion->foto(Database::connection(), $id);
            $request = $this->model->updateStatus($id, $estado);
            if ($request != 1) {
                $arrResponse = ["status" => false,"msg" => "Error"];
            } else {
                insertAuditoria("hum_auditoria", "hum_funciones_id", 2, "Editar", $id, "Preliquidaciones de nomina", "hum_funciones", $this->detalle($id, $arrAntes));
                $arrResponse = ["status" => true];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function delData()
    {
        if (checkPermiso("d", "gestion-humana/procesos/nomina/menu")) {
            $this->exigirActualizada();
            $id = intval($_POST['id']);
            $arrBorrada = $this->detalle($id);
            $request = $this->model->deleteData($id);
            if ($request != "ok") {
                $arrResponse = ["status" => false,"msg" => "Error"];
            } else {
                insertAuditoria("hum_auditoria", "hum_funciones_id", 2, "Eliminar", $id, "Preliquidaciones de nomina", "hum_funciones", $arrBorrada);
                $arrResponse = ["status" => true,"msg" => "Se ha eliminado correctamente."];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    /**
     * Pone en las horas extras y recargos los totales que calcula el servidor, no los del navegador.
     *
     * @return string|null el mensaje si alguna no se puede pagar
     */
    private function calcularHoras(array &$arrData, int $intHoras): ?string
    {
        foreach ($arrData as &$variable) {
            if ($variable['codigo'] !== '02') {
                continue;
            }
            foreach ($variable['detalle'] as &$empleado) {
                try {
                    $pago = PagoHoras::calcular((float) $empleado['salario'], $intHoras, $empleado);
                } catch (InvalidHoras $error) {
                    return $empleado['nombre'].": ".$error->getMessage();
                }
                $empleado['total_extra'] = $pago->extras;
                $empleado['total_recargo'] = $pago->recargos;
                $empleado['total'] = $pago->total();
            }
            unset($empleado);
        }

        return null;
    }

    /** Responde un aviso y termina si faltan las columnas de una migración: corre al abrir la página de ingreso. */
    private function exigirActualizada(): void
    {
        if (!(new PrestacionesPreliquidacion(Database::connection()))->actualizada()) {
            die(json_encode(["status" => false,"actualizar" => true,"msg" => "Hay una actualización pendiente. Cierre la sesión y vuelva a entrar para terminarla."], JSON_UNESCAPED_UNICODE));
        }
    }

    /**
     * Lo que se debe a cada contrato por las prestaciones que calcula el sistema.
     *
     * @throws SinVariablesGenerales
     */
    private function prestaciones(int $intAnio, int $intMes, int $intId): array
    {
        return array_map(
            static fn (array $contratos): array => array_map(static fn ($resultado): array => $resultado->toArray(), $contratos),
            (new PrestacionesPreliquidacion(Database::connection()))->calcular($intAnio, $intMes, $intId)
        );
    }

    /** Pone en cada pago lo que calcula el servidor; devuelve el mensaje si falta un motivo. */
    private function revisarPrestaciones(array &$arrData): ?string
    {
        try {
            $arrData = (new PrestacionesPreliquidacion(Database::connection()))->revisar($arrData, intval($_POST['anio']), intval($_POST['mes']), intval($_POST['consecutivo']));
        } catch (InvalidPrestacion $error) {
            return $error->getMessage();
        }

        return null;
    }

    /** Las de Horas extras, y las de cada prestación por su código de variable. */
    private function normas(): array
    {
        $repository = new NormaRepository(Database::connection());
        $prestaciones = [];
        foreach (Prestacion::cases() as $prestacion) {
            $prestaciones[$prestacion->value] = $repository->catalogo($prestacion->norma())[$prestacion->norma()->value];
        }

        return ["horas" => $repository->catalogo(ConceptoNorma::HorasExtras, ConceptoNorma::HorasMensuales),"prestaciones" => $prestaciones];
    }

    /** Lo que va en el detalle de la auditoría. */
    private function detalle(int $intId, ?array $arrAntes = null): array
    {
        return json_decode(NovedadNomina::Preliquidacion->auditar(Database::connection(), $intId, $arrAntes)->toJson(), true);
    }

    /**
     * Las horas mensuales: las guardadas de esa preliquidación o, si es nueva, las del año.
     *
     * @throws SinVariablesGenerales
     */
    private function horas(int $intVigencia, int $intId): int
    {
        return (new HorasPreliquidacion(Database::connection()))->de($intVigencia, $intId);
    }

    /** El mensaje de que faltan las variables generales o las horas de esa vigencia, o null si existen. */
    private function sinVariables(int $intVigencia, int $intId): ?string
    {
        try {
            HelperNomina::getVariablesGenerales($intVigencia);
            $this->horas($intVigencia, $intId);
        } catch (SinVariablesGenerales $error) {
            return $error->getMessage();
        }

        return null;
    }
}
