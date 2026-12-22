<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Procesos\ConstitucionCierre;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\ActoAdministrativo\TipoActo;
use Modules\Presupuesto\ConstitucionCierre\Constitucion;
use Modules\Presupuesto\ConstitucionCierre\ConstitucionPdf;
use Modules\Presupuesto\ConstitucionCierre\ConstitucionRecorder;
use Modules\Presupuesto\ConstitucionCierre\ConstitucionRepository;
use Modules\Presupuesto\ConstitucionCierre\ConstitucionSpreadsheet;
use Modules\Presupuesto\ConstitucionCierre\InvalidConstitucion;
use Modules\Presupuesto\ConstitucionCierre\LineaConstitucion;
use Modules\Presupuesto\ConstitucionCierre\NuevaConstitucion;
use Modules\Presupuesto\ConstitucionCierre\PlazoConstitucion;
use Modules\Presupuesto\ConstitucionCierre\SaldosCierreQuery;
use Modules\Presupuesto\ConstitucionCierre\TipoConstitucion;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Procesos > Constitución cierre presupuestal: lo común de sus
 * dos opciones, Cuentas por pagar y Reservas de apropiación, que solo cambian
 * el tipo y la ruta (ver docs/es/presupuesto/constitucion-cierre.md). Los
 * permisos son los de cada opción: `r` consulta, `w` constituye y `d` anula.
 */
abstract class ConstitucionCierreController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.$this->opcion());
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    abstract protected function tipo(): TipoConstitucion;

    /** La ruta de las pantallas, sin la acción. */
    abstract protected function ruta(): string;

    /** GET crear: los saldos de la vigencia y el formulario. */
    public function crear(): void
    {
        $this->requirePermission('r');
        $this->pagina('crear', 1, 'Constituir', [
            'nuevo' => ['mostrar' => true, 'url' => $this->url('crear')],
            'guardar' => ['mostrar' => (bool) checkPermiso('w', $this->opcion()), 'funcion' => 'guardar()'],
            'buscar' => ['mostrar' => true, 'url' => $this->url('buscar')],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('crear')],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]);
    }

    /** GET buscar: las constituciones guardadas. */
    public function buscar(): void
    {
        $this->requirePermission('r');
        $this->pagina('buscar', 3, 'Buscar', [
            'nuevo' => ['mostrar' => true, 'url' => $this->url('crear')],
            'buscar' => ['mostrar' => true, 'funcion' => 'buscar()'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('buscar')],
        ]);
    }

    /** GET ver/{id}: una constitución, para imprimirla o anularla. */
    public function ver(string $id): void
    {
        $this->requirePermission('r');
        $this->pagina('ver', 2, 'Ver', [
            'nuevo' => ['mostrar' => true, 'url' => $this->url('crear')],
            'buscar' => ['mostrar' => true, 'url' => $this->url('buscar')],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('ver/'.(int) $id)],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'anular' => ['mostrar' => (bool) checkPermiso('d', $this->opcion()), 'funcion' => 'anular()'],
            'atras' => ['mostrar' => true, 'url' => $this->url('buscar')],
        ], ['id' => (int) $id]);
    }

    /**
     * POST vigencia (vacía: la que toca cerrar, ver vigenciaPropuesta()): los
     * saldos que se pueden constituir, los que fenecen, el plazo y, en las
     * reservas, la apropiación con que se comparan.
     */
    public function getSaldos(): void
    {
        $this->requirePermission('r', json: true);
        $this->responder(function (): array {
            $db = Database::connection();
            $repositorio = new ConstitucionRepository($db);
            if (! $repositorio->hayTablas()) {
                throw new InvalidConstitucion('Faltan las tablas de la constitución del cierre: cierre la sesión y vuelva a entrar para que se creen.');
            }
            $hoy = $this->now('Y-m-d');
            $query = new SaldosCierreQuery($db);
            $vigencias = $query->vigencias($hoy);
            $vigencia = $this->vigencia($vigencias, $hoy);
            $saldos = $query->saldos($this->tipo(), $vigencia);
            $filas = static fn (array $lineas): array => array_map(static fn (LineaConstitucion $linea): array => $linea->toArray(), $lineas);

            return [
                'vigencias' => $vigencias,
                'vigencia' => $vigencia,
                'hoy' => $hoy,
                'plazo' => (new PlazoConstitucion($vigencia))->toArray($hoy),
                'lineas' => $filas($saldos['lineas']),
                'fenecen' => $filas($saldos['fenecen']),
                'constituidas' => $saldos['constituidas'],
                'aviso' => $saldos['aviso'],
                'apropiacion' => $this->tipo() === TipoConstitucion::Reservas ? $query->apropiacion($vigencia) : null,
                'firmantes' => $repositorio->firmantes($this->tipo()),
                'tipos_acto' => array_map(static fn (TipoActo $acto): array => ['codigo' => $acto->value, 'nombre' => $acto->label()], TipoActo::cases()),
                'puede_guardar' => (bool) checkPermiso('w', $this->opcion()),
            ];
        });
    }

    /** POST el formulario (NuevaConstitucion::desde()). */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);
        $this->responder(function (): array {
            $nueva = NuevaConstitucion::desde($this->tipo(), $_POST, $this->now('Y-m-d'));

            return [
                'id' => (new ConstitucionRecorder(Database::connection()))->constituir($nueva, $this->auditContext()),
                'msg' => $this->tipo()->nombre().' de '.$nueva->plazo->vigencia.' constituidas.',
            ];
        });
    }

    /** POST id, motivo. */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);
        $this->responder(function (): array {
            (new ConstitucionRecorder(Database::connection()))->anular($this->tipo(), (int) $this->texto($_POST, 'id'), $this->texto($_POST, 'motivo'), $this->auditContext());

            return ['msg' => 'Constitución anulada: sus saldos se pueden constituir otra vez.'];
        });
    }

    /** POST vigencia, estado, texto. */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);
        $this->responder(function (): array {
            $db = Database::connection();
            $repositorio = new ConstitucionRepository($db);
            $encontradas = $repositorio->hayTablas()
                ? $repositorio->buscar($this->tipo(), $this->texto($_POST, 'vigencia'), $this->texto($_POST, 'estado'), $this->texto($_POST, 'texto'))
                : [];

            return [
                'vigencias' => (new SaldosCierreQuery($db))->vigencias($this->now('Y-m-d')),
                'constituciones' => array_map(static fn (Constitucion $constitucion): array => $constitucion->toArray(), $encontradas),
            ];
        });
    }

    /** POST id: la constitución con sus líneas y sus totales. */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $this->responder(function (): array {
            $constitucion = $this->constitucion((int) $this->texto($_POST, 'id'));
            $nombres = $this->nombresFuente($constitucion);
            $resumen = $constitucion->resumen();
            $filas = static fn (array $grupo, array $nombres = []): array => array_map(
                static fn (int|string $codigo, float $valor): array => ['codigo' => (string) $codigo, 'nombre' => $nombres[$codigo] ?? '', 'valor' => $valor],
                array_keys($grupo),
                $grupo,
            );

            return [
                'constitucion' => $constitucion->toArray(),
                'clases' => $filas($resumen['clase']),
                'fuentes' => $filas($resumen['fuente'], $nombres),
            ];
        });
    }

    /** GET pdf?id=: el acta. */
    public function pdf(): void
    {
        $this->requirePermission('r');
        $constitucion = $this->pedida();
        date_default_timezone_set('America/Bogota');
        (new ConstitucionPdf(
            Issuer::current(Database::mysqli()),
            $constitucion,
            $this->nombresFuente($constitucion),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now('d/m/Y H:i'),
        ))->render()->Output($constitucion->nombreArchivo('pdf'), 'I');
        die();
    }

    /**
     * GET excel?id= (una constitución) o excel?vigencia= (los saldos que se
     * pueden constituir).
     */
    public function excel(): void
    {
        $this->requirePermission('r');
        $notas = [];
        if (isset($_GET['id'])) {
            $constitucion = $this->pedida();
            $lineas = $constitucion->lineas;
            $subtitulo = 'Vigencia '.$constitucion->vigencia().' · N° '.$constitucion->consecutivo.' · '.$constitucion->acto().' · '.$constitucion->estado();
            $archivo = $constitucion->nombreArchivo('xlsx');
        } else {
            $hoy = $this->now('Y-m-d');
            $query = new SaldosCierreQuery(Database::connection());
            $vigencia = $this->vigencia($query->vigencias($hoy), $hoy, $_GET);
            $saldos = $query->saldos($this->tipo(), $vigencia);
            $lineas = $saldos['lineas'];
            $notas = $saldos['aviso'] === '' ? [] : [$saldos['aviso']];
            $subtitulo = 'Saldos por constituir a 31/12/'.$vigencia.((new PlazoConstitucion($vigencia))->abierto($hoy) ? '' : ' (proyección: la vigencia no ha terminado)');
            $archivo = $this->tipo()->archivo().'-'.$vigencia.'-saldos.xlsx';
        }
        $spreadsheet = (new ConstitucionSpreadsheet(Issuer::current(Database::mysqli()), $this->tipo(), $subtitulo, $lineas, $this->now('d/m/Y H:i'), Branding::logoPath(), $notas))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$archivo.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /** La opción del menú, que lleva los permisos. */
    private function opcion(): string
    {
        return $this->ruta().'crear';
    }

    private function url(string $accion): string
    {
        return URL.'/'.$this->ruta().$accion;
    }

    /**
     * @param  array<string, array<string, mixed>>  $botones
     * @param  array<string, mixed>  $datos
     */
    private function pagina(string $vista, int $tipoPagina, string $accion, array $botones, array $datos = []): void
    {
        $data = $datos + [
            'botones' => $botones,
            'titulo_pagina' => $this->tipo()->titulo(),
            'nombre_tipo_pagina' => $accion,
            'tipo_pagina' => $tipoPagina,
            'modulo' => 'presu',
            'vue' => true,
            'js' => 'Presupuesto/Procesos/ConstitucionCierre/constitucion_'.$vista.'.js',
            'ruta' => $this->ruta(),
            'reservas' => $this->tipo() === TipoConstitucion::Reservas,
            'fundamento' => $this->tipo()->fundamento(),
        ];
        $this->view->getView($this, 'Presupuesto/Procesos/ConstitucionCierre/'.$vista, $data, true);
    }

    /**
     * La vigencia pedida si se puede cerrar; si no, la que toca: la actual en
     * diciembre y la anterior el resto del año.
     *
     * @param  list<string>  $vigencias
     * @param  array<string, mixed>|null  $entrada  por defecto, el formulario
     */
    private function vigencia(array $vigencias, string $hoy, ?array $entrada = null): string
    {
        $pedida = $this->texto($entrada ?? $_POST, 'vigencia');
        if (in_array($pedida, $vigencias, true)) {
            return $pedida;
        }
        $anio = (int) substr($hoy, 0, 4);

        return (string) (substr($hoy, 5, 2) === '12' ? $anio : $anio - 1);
    }

    private function constitucion(int $id): Constitucion
    {
        return (new ConstitucionRepository(Database::connection()))->buscarPorId($this->tipo(), $id) ?? throw new InvalidConstitucion('La constitución no existe.');
    }

    /** La de `?id=`, o un 404. */
    private function pedida(): Constitucion
    {
        try {
            return $this->constitucion((int) $this->texto($_GET, 'id'));
        } catch (InvalidConstitucion $error) {
            http_response_code(404);
            die(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
    }

    /**
     * @return array<array-key, string>
     */
    private function nombresFuente(Constitucion $constitucion): array
    {
        $catalogo = new CatalogoRubros(Database::connection());
        $nombres = [];
        foreach (array_keys($constitucion->resumen()['fuente']) as $fuente) {
            $nombres[$fuente] = $catalogo->nombreFuente((string) $fuente);
        }

        return $nombres;
    }

    /**
     * @param  array<string, mixed>  $entrada
     */
    private function texto(array $entrada, string $clave): string
    {
        return is_scalar($entrada[$clave] ?? null) ? trim((string) $entrada[$clave]) : '';
    }

    private function auditContext(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][$this->opcion()] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            $this->now('Y-m-d H:i:s'),
        );
    }

    private function now(string $format): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($format);
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, $this->opcion())) {
            return;
        }
        if ($json) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        header('location: '.URL);
        die();
    }

    /**
     * @param  callable(): array<string, mixed>  $accion
     */
    private function responder(callable $accion): never
    {
        try {
            $respuesta = ['status' => true] + $accion();
        } catch (InvalidConstitucion $error) {
            $respuesta = ['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors];
        } catch (Throwable $error) {
            error_log($this->tipo()->titulo().': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $respuesta = ['status' => false, 'msg' => 'Ha ocurrido un error, inténtelo de nuevo.'];
        }
        $this->respond($respuesta);
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
