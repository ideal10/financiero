<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Contratos\ContratosLaborales;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Toolbar;
use DateTimeImmutable;
use DateTimeZone;
use HelperNomina;
use HelperPaginacion;
use Modules\GestionHumana\Contrato\AvisoContrato;
use Modules\GestionHumana\Contrato\ContratoEncontrado;
use Modules\GestionHumana\Contrato\ContratoFinder;
use Modules\GestionHumana\Contrato\ContratoRepository;
use Modules\GestionHumana\Contrato\ContratoSearch;
use Modules\GestionHumana\Contrato\ContratosSpreadsheet;
use Modules\GestionHumana\Contrato\DuracionContrato;
use Modules\GestionHumana\Contrato\InvalidContrato;
use Modules\GestionHumana\Contrato\TipoContrato;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ContratosLaboralesController extends Controller
{
    /** La opción del menú que lleva los permisos de todas. */
    private const string OPCION = 'gestion-humana/procesos/contratos/menu';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:gestion-humana/procesos/contratos/menu');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function buscar(): void
    {
        if (!checkPermiso("r", self::OPCION)) {
            header("location: ".URL);
            die();
        }
        $barra = (new Toolbar(URL.'/gestion-humana/procesos/contratos/'))
            ->link('new', 'contratos-laborales/crear', checkPermiso("w", self::OPCION))
            ->action('excel')
            ->windows(URL.'/principal/modulo/gestion-humana')
            ->link('back', 'menu');
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => 'Buscar contratos laborales',
            'js' => 'GestionHumana/Procesos/Contratos/ContratosLaborales/buscar.js',
            'acciones' => $barra->toArray(),
            'menu_option' => self::OPCION,
            'pantalla' => [
                'editable' => checkPermiso("u", self::OPCION),
                'estados' => ContratoEncontrado::ESTADOS,
                'avisos' => AvisoContrato::nombres(),
                'norma' => (new NormaRepository(Database::connection()))->catalogo(ConceptoNorma::TipoVinculacion)[ConceptoNorma::TipoVinculacion->value],
                'vinculaciones' => TipoVinculacion::opciones(),
                'contratos' => array_map(static fn (TipoContrato $tipo): array => ['value' => $tipo->value, 'label' => $tipo->nombre()], TipoContrato::cases()),
            ],
        ], true);
    }

    /** POST los filtros: la página de contratos que encuentran. */
    public function busqueda(): never
    {
        $this->exigirPermiso("r");
        $busqueda = (new ContratoFinder(Database::connection()))->buscar(ContratoSearch::fromInput($_POST), $this->ahora());
        $this->responder([
            "status" => true,
            "data" => array_map(static fn (ContratoEncontrado $contrato): array => $contrato->fila(), $busqueda['contratos']),
            "total" => $busqueda['total'],
            "paginas" => $busqueda['paginas'],
            "estados" => $busqueda['estados'],
            "avisos" => $busqueda['avisos'],
            "cargos" => $busqueda['cargos'],
        ]);
    }

    /** POST los filtros: el Excel de todos los que encuentran. */
    public function excel(): never
    {
        $this->exigirPermiso("r");
        $search = ContratoSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $busqueda = (new ContratoFinder(Database::connection()))->buscar($search, $this->ahora());
        $libro = (new ContratosSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search->label(array_column($busqueda['cargos'], 'nombre', 'codigo')[$search->cargo ?? 0] ?? ''),
            $busqueda['contratos'],
            $this->ahora()->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ContratosSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        die();
    }

    public function crear()
    {
        if (checkPermiso("w", "gestion-humana/procesos/contratos/menu")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/contratos-laborales/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/contratos-laborales/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/contratos-laborales/buscar"],
            ];
            $data['titulo_pagina'] = "Contratos laborales";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Contratos/contratos.js";
            $this->view->getView($this, "contratos-crear", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $id = '')
    {
        if (checkPermiso("r", "gestion-humana/procesos/contratos/menu")) {
            $intId = $id;
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w", "gestion-humana/procesos/contratos/menu"),"url" => URL."/gestion-humana/procesos/contratos/contratos-laborales/crear"],
                "guardar" => ["mostrar" => checkPermiso("u", "gestion-humana/procesos/contratos/menu"),"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/contratos-laborales/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/contratos-laborales/ver/$intId"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/contratos/contratos-laborales/buscar"],
            ];
            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Contratos laborales";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['vue'] = 1;
            $data['js'] = "/GestionHumana/Procesos/Contratos/contratos.js";
            $this->view->getView($this, "contratos-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function pdf()
    {
        if (checkPermiso("r", "gestion-humana/procesos/contratos/menu")) {
            $data['titulo_pagina'] = "CONTRATO LABORAL";
            $data['modulo'] = "GESTIÓN HUMANA";
            $data['nombre_archivo'] = "contrato_laboral_".random_int(0, mt_getrandmax()) * 1000;
            $data['con'] = $this->model;
            $this->view->getView($this, "contratos-pdf", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function initialData()
    {
        $this->exigirActualizacion();
        if (checkPermiso("r", "gestion-humana/procesos/contratos/menu")) {
            $arrResponse = [
                "unidades" => $this->model->selectUnidades(),
                "secciones" => $this->model->selecSecciones(),
                "periodos" => $this->model->selectPeriodos(),
                "centros" => $this->model->selectCentros(),
                "riesgos" => $this->model->selectRiesgos(),
            ] + $this->vinculaciones();
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        $this->exigirActualizacion();
        if (checkPermiso("r", "gestion-humana/procesos/contratos/menu")) {
            if ($_POST) {
                $contratos = new ContratoRepository(Database::connection());
                $strTipoVinculacion = strval($_POST['tipo_vinculacion'] ?? '');
                $arrData = json_decode($_POST['data'], true);
                if (!empty($arrData)) {
                    $intConsecutivo = intval($_POST['consecutivo']);
                    $arrPeriodo = $arrData['periodo'];
                    $arrCuenta = $arrData['cuenta_bancaria'];
                    $arrCargo = $arrData['cargo'];
                    $arrTercero = $arrData['tercero'];
                    $arrFormaPago = json_decode($_POST['forma_pago'], true);
                    $strJornada = json_encode(["jornada" => $arrData['jornada'],"horario" => $arrData['horario']], JSON_UNESCAPED_UNICODE);
                    $strContrato = json_encode(["obligaciones" => $arrData['obligaciones'],"clausulas" => $arrData['clausulas']], JSON_UNESCAPED_UNICODE);
                    if ($intConsecutivo == 0 && ($arrTercero['codigo'] == "" || $arrCuenta['numero'] == "" || empty($_POST['vinculacion'])
                    || empty($_POST['ptto_salario']) || empty($_POST['ptto_para']) || empty($_POST['ptto_pagos']) || empty($_POST['unidad']) || empty($_POST['seccion'])
                    || empty($_POST['centro']))) {
                        $arrResponse = ["status" => false,"msg" => "Error de datos, revise los campos"];
                    } elseif ($intConsecutivo != 0 && (empty($_POST['vinculacion']) || empty($_POST['unidad']) || empty($_POST['seccion'])
                    || empty($_POST['centro']) || empty($_POST['cesantias']) || empty($_POST['ptto_para']))) {
                        $arrResponse = ["status" => false,"msg" => "Error de datos, revise los campos"];

                    } elseif ($intConsecutivo == 0 && $strTipoVinculacion == '') {
                        $arrResponse = ["status" => false,"msg" => "Escoja el tipo de vinculación."];
                    } elseif ($intConsecutivo != 0 && (empty($arrCargo['codigo']))) {
                        $arrResponse = ["status" => false,"msg" => "Error de datos, revise los campos"];

                    } else {
                        $strTercero = strClean($arrTercero['codigo']);
                        $intTipoContrato = intval($arrData['contrato']);
                        $intPeriodoId = intval(is_array($arrPeriodo) ? ($arrPeriodo['codigo'] ?? 0) : $arrPeriodo);
                        $strFechaInicio = $arrData['fecha_ingreso'];
                        $strFechaFinal = strval($arrData['fecha_terminacion'] ?? '');
                        $strBancoId = $arrCuenta['banco'];
                        $strCuentaBanco = $arrCuenta['numero'];
                        $intCargoId = $arrCargo['codigo'];
                        $intAutomatico = intval($_POST['automatico']);
                        $strVinculacion = strClean($_POST['vinculacion']);
                        $strPttoSalarios = strClean($_POST['ptto_salario']);
                        $strPttoPagos = strClean($_POST['ptto_pagos']);
                        $strPttoPara = strClean($_POST['ptto_para']);
                        $intUnidad = strClean($_POST['unidad']);
                        $intSeccion = strClean($_POST['seccion']);
                        $intIdbpin = strClean($_POST['id_bpin']);
                        $strMeta = strClean($_POST['meta']);
                        $strIndicador = strClean($_POST['indicador']);
                        $strFuente = strClean($_POST['fuente']);
                        $strCentro = strClean($_POST['centro']);
                        $strTerceroEps = strClean($_POST['tercero_eps']);
                        $strTerceroArl = strClean($_POST['tercero_arl']);
                        $strTerceroAfp = strClean($_POST['tercero_afp']);
                        $strTerceroFondo = strClean($_POST['tercero_fondo']);
                        $strFechaEps = strClean($_POST['fecha_eps']);
                        $strFechaArl = strClean($_POST['fecha_arl']);
                        $strFechaAfp = strClean($_POST['fecha_afp']);
                        $strFechaFondo = strClean($_POST['fecha_fondo']);
                        $intCesantias = strClean($_POST['cesantias']);
                        $intRiesgo = strClean($_POST['riesgo']);
                        $floatSalud = floatval($_POST['salud']);
                        $floatPension = floatval($_POST['pension']);
                        $id = 0;
                        $arrAntes = $intConsecutivo == 0 ? null : $contratos->foto($intConsecutivo);
                        if ($intConsecutivo == 0) {
                            if (checkPermiso("w", "gestion-humana/procesos/contratos/menu")) {
                                try {
                                    $duracion = DuracionContrato::leer(TipoVinculacion::leer($strTipoVinculacion), $intTipoContrato, $strFechaInicio, $strFechaFinal);
                                } catch (InvalidContrato $e) {
                                    die(json_encode(["status" => false,"msg" => $e->getMessage()], JSON_UNESCAPED_UNICODE));
                                }
                                $request = $this->model->insertContrato(
                                    $strTercero,
                                    $duracion->tipo->value,
                                    $intPeriodoId,
                                    $strFechaInicio,
                                    $duracion->terminacion ?? '',
                                    $strBancoId,
                                    $strCuentaBanco,
                                    $intCargoId,
                                    $strJornada,
                                    $strContrato,
                                    $intAutomatico,
                                    $arrCargo['requisitos'],
                                );
                                $id = $request;
                                if ($request !== "existe" && $request > 0) {
                                    $contratos->guardarVinculacion($id, $strTipoVinculacion);
                                }
                            }
                        } else {
                            if (checkPermiso("u", "gestion-humana/procesos/contratos/menu")) {
                                try {
                                    $contratos->guardarVinculacion($intConsecutivo, $strTipoVinculacion, ['tipo' => $intTipoContrato, 'terminacion' => $strFechaFinal]);
                                } catch (InvalidContrato $e) {
                                    die(json_encode(["status" => false,"msg" => $e->getMessage()], JSON_UNESCAPED_UNICODE));
                                }
                                if ($_FILES['pdf']) {
                                    $ruta = 'contrato_'.$intConsecutivo.'_'.bin2hex(random_bytes(6)).'.pdf';
                                    uploadFile($_FILES['pdf'], $ruta);
                                    $request = $this->model->updateRuta($intConsecutivo, $ruta);
                                }
                                $request = $this->model->updateContrato($intConsecutivo, $arrTercero['codigo'], $intAutomatico, $arrCargo['requisitos'], $intCargoId);
                                $id = $intConsecutivo;
                            }
                        }

                        if ($request !== "existe" && $request > 0) {
                            $request_ptto = $this->model->insertPtto(
                                $id,
                                $strVinculacion,
                                $strPttoSalarios,
                                $strPttoPagos,
                                $intUnidad,
                                $intSeccion,
                                $strCentro,
                                $strPttoPara,
                                $strFuente,
                                $intIdbpin,
                                $strIndicador,
                                $arrFormaPago,
                                $strMeta
                            );
                            if (!($request_ptto > 0)) {
                                $arrResponse = ["status" => false,"msg" => "Error al guardar afectación presupuestal."];
                            } else {
                                $request_seguridad = $this->model->insertSeguridad(
                                    $id,
                                    $strTerceroEps,
                                    $strTerceroArl,
                                    $strTerceroAfp,
                                    $strTerceroFondo,
                                    $strFechaEps,
                                    $strFechaArl,
                                    $strFechaAfp,
                                    $strFechaFondo,
                                    $intCesantias,
                                    $intRiesgo,
                                    $floatSalud,
                                    $floatPension
                                );
                                if (!($request_seguridad > 0)) {

                                    $arrResponse = ["status" => false,"msg" => "Error al guardar seguridad social."];
                                } else {
                                    if ($intConsecutivo == 0) {
                                        if ($_FILES['pdf']) {
                                            $ruta = 'contrato_'.$request.'_'.bin2hex(random_bytes(6)).'.pdf';
                                            uploadFile($_FILES['pdf'], $ruta);
                                            $this->model->insertRuta($request, $ruta);
                                        }
                                        $arrResponse = ["status" => true,"msg" => "Contrato creado correctamente","id" => $request];
                                        insertAuditoria("hum_auditoria", "hum_funciones_id", 9, "Crear", $request, "Contratos laborales", "hum_funciones", $this->detalle($request));
                                    } else {
                                        insertAuditoria("hum_auditoria", "hum_funciones_id", 9, "Editar", $intConsecutivo, "Contratos laborales", "hum_funciones", $this->detalle($intConsecutivo, $arrAntes));
                                        $arrResponse = ["status" => true,"msg" => "Datos actualizados correctamente."];
                                    }
                                }
                            }
                        } elseif ($request == "existe" && $intConsecutivo == 0) {
                            $arrResponse = ["status" => false,"msg" => "El tercero ya tiene un contrato asignado con el mismo cargo. En caso de modificaciones debe dirigirse a novedades de contrato"];
                        } else {
                            $arrResponse = ["status" => false,"msg" => "Error al guardar, inténtelo de nuevo."];
                        }
                    }
                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                }
            }
        }
        die();
    }

    public function getEdit()
    {
        $this->exigirActualizacion();
        if (checkPermiso("r", "gestion-humana/procesos/contratos/menu")) {
            if ($_POST) {
                $intId = intval($_POST['codigo']);
                $request = $this->model->selectEdit($intId);
                if (empty($request)) {
                    $arrResponse = ["status" => false,"consecutivo" => searchConsec("hum_contratos ", "id") - 1];
                } else {
                    $arrCargoRequisitos = $request['requisitos'];
                    $arrRequisitos = $this->model->selectRequisitos();
                    if (!empty($arrCargoRequisitos)) {
                        for ($i = 0; $i < count(is_countable($arrRequisitos) ? $arrRequisitos : (array) $arrRequisitos) ; $i++) {
                            $areas = $arrRequisitos[$i];
                            $tipos = $areas['tipos'];
                            for ($j = 0; $j < count(is_countable($tipos) ? $tipos : (array) $tipos) ; $j++) {
                                $tipo = $tipos[$j];
                                $requisitos = $tipo['requisitos'];
                                for ($k = 0; $k < count(is_countable($requisitos) ? $requisitos : (array) $requisitos)  ; $k++) {
                                    $requisito = $requisitos[$k];
                                    $cargoReq = array_values(is_array($arrCargoRequisitos) ? array_filter($arrCargoRequisitos, fn ($e) => $requisito['id'] == $e['requisito_id'] && $tipo['id'] == $e['tipo_id']
                                    && $areas['id'] == $e['funciones_id']) : []);
                                    $requisito['is_checked'] = !empty($cargoReq) ? 1 : 0;
                                    $requisito['checked'] = intval($cargoReq[0]['estado']);
                                    $requisitos[$k] = $requisito;
                                }
                                $tipos[$j]['requisitos'] = $requisitos;
                                $tipos[$j]['is_checked'] = !empty(is_array($requisitos) ? array_filter($requisitos, fn ($e) => $e['is_checked'] == 1) : []) ? 1 : 0;
                            }
                            $arrRequisitos[$i]['tipos'] = $tipos;
                            $arrRequisitos[$i]['is_checked'] = !empty(is_array($tipos) ? array_filter($tipos, fn ($e) => $e['is_checked'] == 1) : []) ? 1 : 0;
                        }
                        $request['requisitos'] = $arrRequisitos;
                    }
                    $arrSeguridad = $request['seguridad'];
                    $arrPtto = $request['ptto'];
                    if (!empty($arrSeguridad)) {
                        $arrSeguridad['tercero_eps'] =  getPaginacionTerceros(1, 1, $arrSeguridad['tercero_eps'])['data'][0];
                        $arrSeguridad['tercero_arl'] =  getPaginacionTerceros(1, 1, $arrSeguridad['tercero_arl'])['data'][0];
                        $arrSeguridad['tercero_afp'] =  getPaginacionTerceros(1, 1, $arrSeguridad['tercero_afp'])['data'][0];
                        $arrSeguridad['tercero_fondo'] =  getPaginacionTerceros(1, 1, $arrSeguridad['tercero_fondo'])['data'][0];
                    } else {
                        $arrSeguridad['tercero_eps'] =  ["codigo" => "","nombre" => "","cedulanit" => ""];
                        $arrSeguridad['tercero_arl'] =  ["codigo" => "","nombre" => "","cedulanit" => ""];
                        $arrSeguridad['tercero_afp'] =  ["codigo" => "","nombre" => "","cedulanit" => ""];
                        $arrSeguridad['tercero_fondo'] =  ["codigo" => "","nombre" => "","cedulanit" => ""];
                    }
                    $request['seguridad'] = $arrSeguridad;
                    $request['cargo'] = HelperNomina::getCargo($request['cargo_id'], $request['tercero']);
                    $request['tercero'] = getPaginacionTerceros(1, 1, $request['tercero'])['data'][0];
                    if ($request['ptto']['indicador'] != "") {
                        $fuente = $arrPtto['fuente'];
                        $indicador = $arrPtto['indicador'];
                        $producto = substr($indicador, 0, 7);
                        $programa = substr($producto, 0, 4);
                        $sector = substr($programa, 0, 2);
                        $bpin = $arrPtto['codigo_bpim'];
                        $meta = $arrPtto['meta'];
                        $proyecto = HelperPaginacion::rubros(1, 1, $bpin, $sector, $programa, $producto, $indicador, $fuente, $meta)['data'][0];
                        $fuente =  getPaginacionFuentes(1, 1, $fuente)['data'][0];
                        $arrPtto['fuente'] = $fuente;
                        $arrPtto['proyecto'] = $proyecto;
                        $request['ptto'] = $arrPtto;
                    }
                    $arrResponse = [
                        "status" => true,
                        "data" => $request,
                        "consecutivos" => getConsecutivos("hum_contratos", "id"),
                        "unidades" => $this->model->selectUnidades(),
                        "secciones" => $this->model->selecSecciones(),
                        "periodos" => $this->model->selectPeriodos(),
                        "centros" => $this->model->selectCentros(),
                        "riesgos" => $this->model->selectRiesgos(),
                    ] + $this->vinculaciones();
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getSearch()
    {
        $this->exigirActualizacion();
        if (checkPermiso("r", "gestion-humana/procesos/contratos/menu")) {
            if ($_POST) {
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                $strSector = strClean($_POST['sector']);
                $strPrograma = strClean($_POST['programa']);
                $strProducto = strClean($_POST['producto']);
                $strIndicador = strClean($_POST['indicador']);
                if ($strTipo == "terceros") {
                    $request = getPaginacionTerceros($intPaginas, $intPaginaNow, $strBuscar);
                } elseif ($strTipo == "cargos") {
                    $request = getPaginacionCargos($intPaginas, $intPaginaNow, $strBuscar);
                } elseif ($strTipo == "rubros") {
                    $request = HelperPaginacion::rubros($intPaginas, $intPaginaNow, $strBuscar, $strSector, $strPrograma, $strProducto, $strIndicador);
                } elseif ($strTipo == "fuentes") {
                    $request = getPaginacionFuentes($intPaginas, $intPaginaNow, $strBuscar);
                }
                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    /** Cambia el tipo de vinculación desde Buscar. POST contrato y vinculacion. */
    public function vinculacion(): never
    {
        $this->exigirPermiso("u");
        $contratos = new ContratoRepository(Database::connection());
        $intId = intval($_POST['contrato'] ?? 0);
        $arrAntes = $contratos->foto($intId);
        try {
            $tipo = $contratos->guardarVinculacion($intId, strval($_POST['vinculacion'] ?? ''));
        } catch (InvalidContrato $e) {
            $this->responder(["status" => false,"msg" => $e->getMessage()]);
        }
        insertAuditoria("hum_auditoria", "hum_funciones_id", 9, "Editar", $intId, "Contratos laborales", "hum_funciones", $this->detalle($intId, $arrAntes));
        $busqueda = (new ContratoFinder(Database::connection()))->buscar(new ContratoSearch(numero: $intId), $this->ahora());
        $this->responder(["status" => true,"msg" => "Contrato $intId: ".$tipo->nombre().".","fila" => $busqueda['contratos'][0]->fila(),"avisos" => $busqueda['avisos']]);
    }

    private function exigirPermiso(string $permiso): void
    {
        $this->exigirActualizacion();
        if (!checkPermiso($permiso, self::OPCION)) {
            $this->responder(["status" => false,"msg" => "No tiene permiso para esta acción."]);
        }
    }

    private function responder(array $respuesta): never
    {
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    private function ahora(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    /** Sin la columna nueva no se puede leer ni guardar un contrato: se dice qué hacer en vez de fallar. */
    private function exigirActualizacion(): void
    {
        if (!(new ContratoRepository(Database::connection()))->actualizada()) {
            die(json_encode(["status" => false,"actualizar" => true,"msg" => "Hay una actualización pendiente. Cierre la sesión y vuelva a entrar para terminarla."], JSON_UNESCAPED_UNICODE));
        }
    }

    /** La lista de tipos y su norma, para las tres pantallas. */
    private function vinculaciones(): array
    {
        return [
            "vinculaciones" => TipoVinculacion::opciones(),
            "normas" => (new NormaRepository(Database::connection()))->catalogo(ConceptoNorma::TipoVinculacion),
        ];
    }

    /** Lo que va en el detalle de la auditoría. */
    private function detalle(int $intId, ?array $arrAntes = null): array
    {
        return json_decode((new ContratoRepository(Database::connection()))->auditar($intId, $arrAntes)->toJson(), true);
    }
}
