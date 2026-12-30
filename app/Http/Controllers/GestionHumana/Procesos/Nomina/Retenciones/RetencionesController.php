<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Retenciones;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use CalculosNovedadModel;
use HelperNomina;
use HelperVarios;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\Retencion\FilaRetencion;
use Modules\GestionHumana\Retencion\InvalidRetencion;
use Modules\GestionHumana\Retencion\LiquidadorRetencion;
use Modules\GestionHumana\Retencion\OpcionesRetencion;
use Modules\GestionHumana\Retencion\PagosRepository;
use Modules\GestionHumana\Retencion\RetencionRecorder;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use NovedadModel;

HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/NovedadModel");
HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/CalculosNovedadModel");
/**
 * Gestión Humana > Procesos > Nómina > Aplicar retenciones: la retención en la
 * fuente de una preliquidación. El cálculo y el guardado están en
 * Modules\GestionHumana\Retencion (ver docs/es/gestion-humana/retencion.md).
 */
class RetencionesController extends Controller
{
    private const string OPTION = 'gestion-humana/procesos/nomina/menu';

    private $novedad;
    private $calculo;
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

        $this->novedad = new NovedadModel();
        $this->calculo = new CalculosNovedadModel();
    }

    public function buscar()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/retenciones/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/menu"],
            ];
            $data['titulo_pagina'] = "Retenciones";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "hum";
            $data['js'] = "/GestionHumana/Procesos/Nomina/retenciones.js";
            $this->view->getView($this, "retenciones-buscar", $data);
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
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
            ];
            $data['vue'] = true;
            $data['titulo_pagina'] = "Retención en la fuente";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "hum";
            $data['editable'] = true;
            $data['js'] = "/GestionHumana/Procesos/Nomina/retencion.js";
            $this->view->getView($this, "retenciones-crear", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $id = '')
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intId = intval($id);
            $data['editable'] = checkPermiso("u", self::OPTION) && $this->isEditable($this->model->selectRetencionEdit($intId));
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/retenciones/crear"],
                "guardar" => ["mostrar" => $data['editable'],"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/ver/$intId"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
            ];
            $data['vue'] = true;
            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Retención en la fuente";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "hum";
            $data['js'] = "/GestionHumana/Procesos/Nomina/retencion.js";
            $this->view->getView($this, "retenciones-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /** Las preliquidaciones sin liquidar y las normas del cálculo. */
    public function getData()
    {
        if (checkPermiso("r", self::OPTION)) {
            $this->responder(["status" => true,"novedades" => $this->novedad->selectNovedades(),"normas" => $this->getNormas()]);
        }
        die();
    }

    /** POST codigo (la preliquidación) y opciones: de cada empleado, lo que lee OpcionesRetencion::fromInput(). */
    public function getCalculo()
    {
        if (checkPermiso("r", self::OPTION)) {
            $this->intentar(fn (): array => ["data" => array_map(
                fn (FilaRetencion $fila): array => $fila->toArray(),
                $this->calcular(intval($_POST['codigo'] ?? 0), $this->getEntradas('opciones')),
            )]);
        }
        die();
    }

    /**
     * POST consecutivo (0 para crear), novedad, fecha y data: de cada empleado,
     * sus opciones, la calculada que vio, la retención y de qué pago se descuenta.
     */
    public function save()
    {
        $intId = intval($_POST['consecutivo'] ?? 0);
        if (checkPermiso($intId > 0 ? "u" : "w", self::OPTION)) {
            $this->intentar(function () use ($intId): array {
                $strTipo = $this->model->selectCodigoRetencion();
                if ($strTipo == "") {
                    throw new InvalidRetencion('No existe la retención para nómina. Escójala en Parametrización > Nómina > Parámetros.');
                }
                $intNovedad = intval($_POST['novedad'] ?? 0);
                $arrEntradas = $this->getEntradas('data');
                $id = (new RetencionRecorder(Database::connection()))->guardar($intId, $intNovedad, (string) ($_POST['fecha'] ?? ''), $strTipo, $this->calcular($intNovedad, $arrEntradas), $arrEntradas, $this->audit());

                return ["msg" => "Datos guardados correctamente.","id" => $id];
            });
        }
        die();
    }

    /**
     * Una retención guardada. Si se puede editar, con la cuenta de hoy; si no,
     * con la que se guardó.
     */
    public function getEdit()
    {
        if (checkPermiso("r", self::OPTION)) {
            $intId = intval($_POST['codigo'] ?? 0);
            $arrRetencion = $this->model->selectRetencionEdit($intId);
            if (empty($arrRetencion)) {
                $this->responder(["status" => false,"consecutivo" => searchConsec("hum_retencionesfun_cab ", "id") - 1]);
                die();
            }
            $this->intentar(function () use ($arrRetencion): array {
                $arrGuardadas = $arrRetencion['detalle'];
                $isEditable = checkPermiso("u", self::OPTION) && $this->isEditable($arrRetencion);
                unset($arrRetencion['detalle']);

                return ["data" => $arrRetencion + [
                    "editable" => $isEditable,
                    "filas" => $isEditable ? $this->unir($this->calcular(intval($arrRetencion['novedad_id']), $arrGuardadas), $arrGuardadas) : $arrGuardadas,
                ],"normas" => $this->getNormas(),"consecutivos" => getConsecutivos("hum_retencionesfun_cab", "id")];
            });
        }
        die();
    }

    public function getSearch()
    {
        if (checkPermiso("r", self::OPTION)) {
            $this->responder($this->model->selectRetencionesSearch((string) $_POST['fecha_inicial'], (string) $_POST['fecha_final'], trim((string) $_POST['codigo'])));
        }
        die();
    }

    /** POST id y estado (S activa, N inactiva). */
    public function changeData()
    {
        if (checkPermiso("u", self::OPTION)) {
            $this->intentar(function (): array {
                (new RetencionRecorder(Database::connection()))->cambiarEstado(intval($_POST['id'] ?? 0), ($_POST['estado'] ?? '') === 'S', $this->audit());

                return [];
            });
        }
        die();
    }

    /**
     * @param  list<array<string, mixed>>  $arrEntradas
     * @return list<FilaRetencion>
     */
    private function calcular(int $intNovedad, array $arrEntradas): array
    {
        $arrNovedades = $this->novedad->selectNovedad($intNovedad);
        if (empty($arrNovedades)) {
            throw new InvalidRetencion('La preliquidación no tiene pagos.');
        }
        $arrOpciones = [];
        foreach ($arrEntradas as $entrada) {
            $arrOpciones['d'.($entrada['documento'] ?? '')] = OpcionesRetencion::fromInput($entrada, (string) ($entrada['nombre'] ?? $entrada['documento'] ?? ''));
        }
        $liquidador = new LiquidadorRetencion(new PagosRepository(Database::connection()), fn (int $intVigencia): float => (float) HelperNomina::getVariablesGenerales($intVigencia)['uvt']);

        return $liquidador->calcular($this->calculo->getNovedadesCalculadas($arrNovedades)['novedades'], intval($arrNovedades[0]['vigencia']), intval($arrNovedades[0]['mes']), $intNovedad, $arrOpciones);
    }

    /**
     * La cuenta de hoy con la retención y el pago que se guardaron.
     *
     * @param  list<FilaRetencion>  $filas
     * @param  list<array<string, mixed>>  $arrGuardadas
     * @return list<array<string, mixed>>
     */
    private function unir(array $filas, array $arrGuardadas): array
    {
        $arrPorDocumento = array_column($arrGuardadas, null, 'documento');

        return array_map(static function (FilaRetencion $fila) use ($arrPorDocumento): array {
            $guardada = $arrPorDocumento[$fila->documento] ?? null;

            return $fila->toArray() + ($guardada === null ? [] : ['retencion' => (float) $guardada['retencion'], 'tipo_pago' => $guardada['tipo_pago']]);
        }, $filas);
    }

    private function isEditable($arrRetencion): bool
    {
        return ! empty($arrRetencion) && $arrRetencion['estado'] === 'S' && intval($arrRetencion['id_nom']) === 0;
    }

    /** @return list<array<string, mixed>> */
    private function getEntradas(string $strCampo): array
    {
        $arrEntradas = json_decode((string) ($_POST[$strCampo] ?? ''), true);

        return is_array($arrEntradas) ? array_values(array_filter($arrEntradas, is_array(...))) : [];
    }

    private function getNormas(): array
    {
        return (new NormaRepository(Database::connection()))->catalogo(
            ConceptoNorma::RetencionPagos,
            ConceptoNorma::RetencionProcedimiento,
            ConceptoNorma::RetencionDeducciones,
            ConceptoNorma::RetencionExenta,
            ConceptoNorma::RetencionTope,
            ConceptoNorma::RetencionTarifa,
        );
    }

    /** @param  \Closure(): array<string, mixed>  $accion */
    private function intentar(\Closure $accion): void
    {
        try {
            $arrResponse = ["status" => true] + $accion();
        } catch (InvalidRetencion|SinVariablesGenerales $error) {
            $arrResponse = ["status" => false,"msg" => $error->getMessage()];
        } catch (\Throwable $error) {
            error_log((string) $error);
            $arrResponse = ["status" => false,"msg" => "No se pudo completar. Intente de nuevo."];
        }
        $this->responder($arrResponse);
    }

    private function responder(array $arrResponse): void
    {
        echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
    }

    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new \DateTimeImmutable('now', new \DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }
}
