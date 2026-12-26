<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Reportes;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Planeacion\RadiografiaProyecto\DocumentoEjecucion;
use Modules\Planeacion\RadiografiaProyecto\DocumentosEjecucionQuery;
use Modules\Planeacion\RadiografiaProyecto\Enlace;
use Modules\Planeacion\RadiografiaProyecto\EstadoCuadre;
use Modules\Planeacion\RadiografiaProyecto\FichaQuery;
use Modules\Planeacion\RadiografiaProyecto\Hallazgo;
use Modules\Planeacion\RadiografiaProyecto\ModificacionRubro;
use Modules\Planeacion\RadiografiaProyecto\Radiografia;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaPdf;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaQuery;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaSearch;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaSpreadsheet;
use Modules\Planeacion\RadiografiaProyecto\RadiografiasPdf;
use Modules\Planeacion\RadiografiaProyecto\RadiografiasSpreadsheet;
use Modules\Planeacion\RadiografiaProyecto\RubroProyecto;
use Modules\Planeacion\RadiografiaProyecto\SolicitudDelProyecto;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Throwable;

/**
 * Planeación > Reportes > Radiografía de proyectos: el listado y la de cada
 * uno. Solo consulta; la lógica está en Modules\Planeacion\RadiografiaProyecto
 * (ver docs/es/planeacion/radiografia-proyecto.md).
 */
final class RadiografiaProyectoController extends Controller
{
    private const string RUTA = 'planeacion/reportes/radiografia-proyecto';

    private const string OPCION = self::RUTA.'/buscar';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:planeacion/reportes/radiografia-proyecto/buscar');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    public function buscar(): void
    {
        $this->exigir();
        $vigencias = $this->query()->vigencias();
        $this->view->getView($this, 'Planeacion/Reportes/RadiografiaProyecto/buscar', [
            'botones' => $this->botones(self::OPCION),
            'nombre_tipo_pagina' => 'Buscar',
            'tipo_pagina' => 3,
            'js' => 'Planeacion/Reportes/radiografia_proyecto_buscar.js',
            'vigencias' => $vigencias === [] ? [$this->ahora('Y')] : $vigencias,
            'vigencia' => in_array($this->ahora('Y'), $vigencias, true) ? $this->ahora('Y') : ($vigencias[0] ?? $this->ahora('Y')),
        ] + self::pagina(), true);
    }

    /** GET ver/{bpin}?vigencia=AAAA */
    public function ver(string $bpin): void
    {
        $this->exigir();
        $vigencia = $this->vigencia($_GET);
        $this->view->getView($this, 'Planeacion/Reportes/RadiografiaProyecto/ver', [
            'botones' => [
                'buscar' => ['mostrar' => true, 'url' => URL.'/'.self::OPCION],
                // Con la vigencia, el listado repite la última búsqueda.
                'atras' => ['mostrar' => true, 'url' => URL.'/'.self::OPCION.'?vigencia='.$vigencia],
            ] + $this->botones(self::RUTA.'/ver/'.rawurlencode($bpin).'?vigencia='.$vigencia),
            'nombre_tipo_pagina' => 'Ver',
            'tipo_pagina' => 2,
            'js' => 'Planeacion/Reportes/radiografia_proyecto_ver.js',
            'bpin' => $bpin,
            'vigencia' => $vigencia,
        ] + self::pagina(), true);
    }

    /** POST los filtros (RadiografiaSearch::fromInput()). */
    public function getBusqueda(): void
    {
        $this->exigir(json: true);
        $this->responderCon(function (): array {
            $search = RadiografiaSearch::fromInput($_POST, $this->ahora('Y'));
            $todos = $this->query()->deVigencia($search->vigencia, $this->ahora('Y-m-d'));
            $estados = array_fill_keys(array_keys(EstadoCuadre::nombres()), 0);
            $filas = [];
            foreach (array_filter($todos, $search->matches(...)) as $proyecto) {
                $hallazgos = $proyecto->hallazgos();
                $estado = EstadoCuadre::de($hallazgos);
                $estados[$estado->value]++;
                if ($search->status === '' || $search->status === $estado->value) {
                    $filas[] = [
                        'bpin' => $proyecto->bpin,
                        'nombre' => $proyecto->nombre,
                        'programa' => $proyecto->programa,
                        'en_banco' => $proyecto->id > 0,
                        'estado' => $estado->value,
                        'nombre_estado' => $estado->nombre(),
                        'revisar' => array_values(array_unique(array_map(static fn (Hallazgo $hallazgo): string => $hallazgo->titulo, $hallazgos))),
                    ] + $proyecto->totales();
                }
            }

            return ['data' => $filas, 'estados' => $estados, 'opciones' => self::opciones($todos)];
        });
    }

    /** POST bpin y vigencia: todo menos los documentos, que tardan más. */
    public function getDatos(): void
    {
        $this->exigir(json: true);
        $this->responderCon(function (): array {
            $proyecto = $this->pedido($_POST);
            if ($proyecto === null) {
                return ['status' => false, 'msg' => 'El proyecto no tiene recursos ni solicitudes en esa vigencia.'];
            }
            $hallazgos = $proyecto->hallazgos();
            $estado = EstadoCuadre::de($hallazgos);

            return [
                'proyecto' => [
                    'id' => $proyecto->id,
                    'bpin' => $proyecto->bpin,
                    'nombre' => $proyecto->nombre,
                    'programa' => $proyecto->programa,
                    'activo' => $proyecto->activo,
                    'inscrito' => $proyecto->inscrito,
                    'vigencia' => $proyecto->vigencia,
                    'estado' => $estado->value,
                    'nombre_estado' => $estado->nombre(),
                    'ficha' => $this->ficha($proyecto),
                    'enlace' => $proyecto->id > 0 ? self::enlace(new Enlace('Abrir en el banco de proyectos', Enlace::banco($proyecto->id)->ruta, Enlace::banco($proyecto->id)->opcion)) : null,
                ],
                'totales' => $proyecto->totales(),
                'rubros' => array_map(static fn (RubroProyecto $rubro): array => $rubro->toArray(), $proyecto->rubros),
                'hallazgos' => array_map(static fn (Hallazgo $hallazgo): array => [
                    'nivel' => $hallazgo->nivel,
                    'nombre_nivel' => $hallazgo->nombreNivel(),
                    'titulo' => $hallazgo->titulo,
                    'rubro' => $hallazgo->rubro,
                    'valor' => $hallazgo->valor,
                    'porque' => $hallazgo->porque,
                    'solucion' => $hallazgo->solucion,
                    'enlaces' => array_values(array_filter(array_map(self::enlace(...), $hallazgo->enlaces))),
                ], $hallazgos),
                'solicitudes' => array_map(static fn (SolicitudDelProyecto $solicitud): array => [
                    'numero' => $solicitud->numero,
                    'fecha' => $solicitud->fecha,
                    'vencimiento' => $solicitud->vencimiento,
                    'area' => $solicitud->area,
                    'objeto' => $solicitud->objeto,
                    'estado' => $solicitud->estado->value,
                    'nombre_estado' => $solicitud->estado->nombre(),
                    'valor' => $solicitud->valor(),
                    'certificado' => $solicitud->certificado,
                    'fecha_certificado' => $solicitud->fechaCertificado,
                    'anulados' => $solicitud->anulados,
                    'enlace' => self::enlace(Enlace::solicitud($solicitud->numero)),
                    'enlace_certificado' => $solicitud->certificado > 0 ? self::enlace(Enlace::certificado($solicitud->certificado, $solicitud->vigenciaCertificado)) : null,
                ], $proyecto->solicitudes),
                'modificaciones' => array_map(static fn (ModificacionRubro $modificacion): array => [
                    'planeacion' => $modificacion->planeacion,
                    'nombre' => $modificacion->nombre(),
                    'acto' => $modificacion->consecutivo,
                    'descripcion' => $modificacion->descripcion,
                    'fecha' => $modificacion->fecha,
                    'estado' => $modificacion->estado,
                    'nombre_estado' => $modificacion->nombreEstado(),
                    'indicador' => $modificacion->indicador,
                    'fuente' => $modificacion->fuente,
                    'medio_pago' => $modificacion->medioPago,
                    'movimiento' => $modificacion->movimiento(),
                    'enlace' => self::enlace($modificacion->enlace()),
                ], $proyecto->modificaciones),
            ];
        });
    }

    /** POST bpin y vigencia: los CDP, RP, obligaciones y pagos. */
    public function getDocumentos(): void
    {
        $this->exigir(json: true);
        $this->responderCon(function (): array {
            $proyecto = $this->pedido($_POST);

            return ['documentos' => $proyecto === null ? [] : array_map(static function (DocumentoEjecucion $documento): array {
                $enlace = Enlace::documento($documento->clase, $documento->numero, $documento->vigencia);

                return ['enlace' => $enlace === null ? null : self::enlace($enlace)] + get_object_vars($documento);
            }, (new DocumentosEjecucionQuery(Database::connection()))->deProyecto($proyecto))];
        });
    }

    /** GET: el listado con los filtros en la URL o, con el BPIN, un proyecto. */
    public function excel(string $bpin = ''): void
    {
        $this->exigir();
        if ($bpin !== '') {
            $excel = new RadiografiaSpreadsheet($this->entidad(), $this->pedidoOError($bpin), $this->ahora('d/m/Y H:i'), Branding::logoPath());
            $this->descargar($excel->build(), $excel->fileName());
        }
        $search = RadiografiaSearch::fromInput($_GET, $this->ahora('Y'));
        $this->descargar((new RadiografiasSpreadsheet($this->entidad(), $search, $this->encontrados($search), $this->ahora('d/m/Y H:i'), Branding::logoPath()))->build(), RadiografiasSpreadsheet::FILE_NAME);
    }

    /** GET: como excel(). El de un proyecto trae también su ejecución y lo de Planeación. */
    public function pdf(string $bpin = ''): void
    {
        $this->exigir();
        $impreso = [Branding::logoPath(), (string) ($_SESSION['nickusu'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? ''), $this->ahora('d/m/Y H:i')];
        if ($bpin !== '') {
            $proyecto = $this->pedidoOError($bpin);
            $pdf = new RadiografiaPdf($this->entidad(), $proyecto, $this->ficha($proyecto), (new DocumentosEjecucionQuery(Database::connection()))->deProyecto($proyecto), ...$impreso);
            $pdf->render()->Output($pdf->fileName(), 'I');
            die();
        }
        $search = RadiografiaSearch::fromInput($_GET, $this->ahora('Y'));
        (new RadiografiasPdf($this->entidad(), $search, $this->encontrados($search), ...$impreso))->build()->render()->Output(RadiografiasPdf::FILE_NAME, 'I');
        die();
    }

    /**
     * Los del listado, también con el filtro de estado.
     *
     * @return list<Radiografia>
     */
    private function encontrados(RadiografiaSearch $search): array
    {
        return array_values(array_filter(
            $this->query()->deVigencia($search->vigencia, $this->ahora('Y-m-d')),
            static fn (Radiografia $proyecto): bool => $search->matches($proyecto) && ($search->status === '' || EstadoCuadre::de($proyecto->hallazgos())->value === $search->status),
        ));
    }

    private function pedidoOError(string $bpin): Radiografia
    {
        $proyecto = $this->pedido(['bpin' => $bpin] + $_GET);
        if ($proyecto === null) {
            http_response_code(404);
            die('El proyecto no tiene datos en esa vigencia.');
        }

        return $proyecto;
    }

    /** @return array<string, mixed>|null  lo que Planeación registró; null si no está en el banco */
    private function ficha(Radiografia $proyecto): ?array
    {
        return $proyecto->id > 0 ? (new FichaQuery(Database::connection()))->deProyecto($proyecto->id, $proyecto->vigencia) : null;
    }

    private function descargar(Spreadsheet $libro, string $nombre): never
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.preg_replace('/[^\w.-]/', '_', $nombre).'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * Solo las pantallas que el usuario puede abrir.
     *
     * @return array{texto: string, url: string}|null
     */
    private static function enlace(Enlace $enlace): ?array
    {
        return ($_SESSION['opciones_permisos'][$enlace->opcion]['r'] ?? false) ? ['texto' => $enlace->texto, 'url' => URL.'/'.$enlace->ruta] : null;
    }

    /**
     * Los programas y las fuentes de los proyectos de la vigencia, para los filtros.
     *
     * @param  list<Radiografia>  $proyectos
     * @return array{programas: list<array{codigo: string, nombre: string}>, fuentes: list<array{codigo: string, nombre: string}>}
     */
    private static function opciones(array $proyectos): array
    {
        $programas = $fuentes = [];
        foreach ($proyectos as $proyecto) {
            $codigo = $proyecto->codigoPrograma();
            if ($codigo !== '') {
                $programas['p'.$codigo] = ['codigo' => $codigo, 'nombre' => explode(' - ', $proyecto->programa, 2)[1] ?? ''];
            }
            foreach ($proyecto->rubros as $rubro) {
                $fuentes['f'.$rubro->fuente] = ['codigo' => $rubro->fuente, 'nombre' => $rubro->nombreFuente];
            }
        }
        ksort($programas, SORT_STRING);
        ksort($fuentes, SORT_STRING);

        return ['programas' => array_values($programas), 'fuentes' => array_values($fuentes)];
    }

    /** @param  array<array-key, mixed>  $entrada  bpin y vigencia */
    private function pedido(array $entrada): ?Radiografia
    {
        $bpin = is_string($entrada['bpin'] ?? null) ? trim($entrada['bpin']) : '';

        return $bpin === '' ? null : $this->query()->deProyecto($bpin, $this->vigencia($entrada), $this->ahora('Y-m-d'));
    }

    /** @param  array<array-key, mixed>  $entrada */
    private function vigencia(array $entrada): string
    {
        return RadiografiaSearch::fromInput($entrada, $this->ahora('Y'))->vigencia;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function botones(string $duplicar): array
    {
        return [
            'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/planeacion'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.$duplicar],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function pagina(): array
    {
        return ['titulo_pagina' => 'Radiografía de proyectos', 'modulo' => 'plan', 'cargando' => true, 'vue' => true];
    }

    private function query(): RadiografiaQuery
    {
        return new RadiografiaQuery(Database::connection());
    }

    /** La entidad, con el correo del módulo de Planeación. */
    private function entidad(): Issuer
    {
        return Issuer::current(Database::mysqli())->withEmail((string) (getEntidadModulo(9)['correo'] ?? ''));
    }

    private function ahora(string $formato): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($formato);
    }

    private function exigir(bool $json = false): void
    {
        if (checkPermiso('r', self::OPCION)) {
            return;
        }
        if ($json) {
            $this->responder(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        header('location: '.URL);
        die();
    }

    /**
     * @param  callable(): array<string, mixed>  $leer
     */
    private function responderCon(callable $leer): never
    {
        try {
            $respuesta = $leer() + ['status' => true];
        } catch (Throwable $error) {
            error_log('Radiografía de proyectos: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $respuesta = ['status' => false, 'msg' => 'No se pudo leer la información, inténtelo de nuevo.'];
        }
        $this->responder($respuesta);
    }

    /**
     * @param  array<string, mixed>  $respuesta
     */
    private function responder(array $respuesta): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        die();
    }
}
