<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Procesos;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use App\Search\SearchInput;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Planeacion\BancoProyectos\InvalidProyecto;
use Modules\Planeacion\CertificadoProyecto\InvalidCertificadoProyecto;
use Modules\Planeacion\SolicitudProyecto\InvalidSolicitudProyecto;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Lo que comparten las pantallas de Ciclo de proyecto y Modificaciones al
 * proyecto: la sesión, los permisos, las páginas y las respuestas JSON. La lógica está en
 * Modules\Planeacion.
 */
abstract class DocumentoPlaneacionController extends Controller
{
    use ConAuditoriaPlaneacion {
        auditoria as protected;
    }

    /** La carpeta de la ruta. */
    protected const string RUTA = '';

    /** Lo que sigue a la ruta en su opción del menú, que lleva los permisos. */
    protected const string OPCION = 'crear';

    protected const string TITULO = '';

    /** La carpeta de las vistas, dentro de Planeacion/Procesos. */
    protected const string VISTAS = '';

    protected const string SCRIPT = '';

    /** La página del módulo del menú donde está la opción. */
    protected const string MODULO = URL.'/principal/modulo/planeacion';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /** La abre el menú: quien solo puede consultar pasa a Buscar. */
    public function crear(): void
    {
        if (! $this->puede('w') && $this->puede('r')) {
            $this->redirigir($this->base().'/buscar');
        }
        $this->exigirPagina('w');
        $this->pagina('Crear', 1, 'crear', static::SCRIPT, [
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => $this->puede('r'), 'url' => $this->base().'/buscar'],
            'ventana' => ['mostrar' => true, 'url' => static::MODULO],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->base().'/crear'],
            'atras' => ['mostrar' => true, 'url' => $this->base().'/buscar'],
        ], ['editable' => true] + $this->paraCrear());
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    protected function paginaBuscar(array $extra): void
    {
        $this->exigirPagina('r');
        $this->pagina('Buscar', 3, 'buscar', static::SCRIPT.'_buscar', [
            'nuevo' => ['mostrar' => $this->puede('w'), 'url' => $this->base().'/crear'],
            'ventana' => ['mostrar' => true, 'url' => static::MODULO],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->base().'/buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ], $extra);
    }

    /**
     * @param  string  $documento  lo que sigue a ver/ y a pdf/
     * @param  bool  $modificable  si su estado permite guardarlo
     * @param  bool  $anulable  si su estado permite anularlo
     * @param  array<string, mixed>  $extra
     * @param  array<string, array<string, mixed>>  $botones  los propios de la pantalla, o los que cambian
     */
    protected function paginaVer(string $documento, bool $modificable, bool $anulable, array $extra, array $botones = []): void
    {
        $editable = $modificable && $this->puede('u');
        $this->pagina('Ver', 2, 'ver', static::SCRIPT, [
            'nuevo' => ['mostrar' => $this->puede('w'), 'url' => $this->base().'/crear'],
            'guardar' => ['mostrar' => $editable, 'funcion' => 'save()'],
            'anular' => ['mostrar' => $anulable && $this->puede('d'), 'nombre' => 'Anular', 'evento' => '@click', 'funcion' => 'anular()'],
            'buscar' => ['mostrar' => true, 'url' => $this->base().'/buscar'],
            'ventana' => ['mostrar' => true, 'url' => static::MODULO],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->base().'/ver/'.$documento],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => $this->base().'/buscar?documento='.rawurlencode($documento)],
            ...$botones,
        ], ['editable' => $editable] + $extra);
    }

    /**
     * Lo que la vista de Crear necesita además.
     *
     * @return array<string, mixed>
     */
    protected function paraCrear(): array
    {
        return [];
    }

    protected function base(): string
    {
        return URL.'/'.static::RUTA;
    }

    /** Con el menú sin sincronizar, los permisos siguen en su ruta anterior: Buscar. */
    protected function opcion(): string
    {
        $opcion = static::RUTA.'/'.static::OPCION;

        return isset($_SESSION['opciones_permisos'][$opcion]) ? $opcion : static::RUTA.'/buscar';
    }

    /** La función de la auditoría: el nombre de la opción, tal como está en el menú. */
    protected function funcion(): string
    {
        return (string) ($_SESSION['opciones_permisos'][$this->opcion()]['nombre'] ?? static::TITULO);
    }

    protected function puede(string $permiso): bool
    {
        return (bool) checkPermiso($permiso, $this->opcion());
    }

    protected function exigirPagina(string $permiso): void
    {
        if (! $this->puede($permiso)) {
            $this->redirigir(URL);
        }
    }

    protected function exigir(string $permiso): void
    {
        if (! $this->puede($permiso)) {
            $this->responder(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
    }

    protected function redirigir(string $url): never
    {
        header('location: '.$url);
        die();
    }

    /**
     * Guarda o anula y responde; el campo de un dato no válido va con su
     * mensaje, para mostrarlo junto a él.
     *
     * @param  Closure(): array<string, mixed>  $accion
     */
    protected function escribir(Closure $accion): never
    {
        try {
            $respuesta = ['status' => true, ...$accion()];
        } catch (InvalidSolicitudProyecto|InvalidCertificadoProyecto|InvalidProyecto $error) {
            $respuesta = ['status' => false, 'msg' => $error->getMessage(), 'campo' => $error->campo];
        }

        $this->responder($respuesta);
    }

    /**
     * El formulario, que viaja como JSON en el campo data.
     *
     * @return array<array-key, mixed>
     */
    protected function datos(): array
    {
        $datos = json_decode($this->texto('data'), true);

        return is_array($datos) ? $datos : [];
    }

    protected function texto(string $campo): string
    {
        return is_scalar($_POST[$campo] ?? null) ? trim((string) $_POST[$campo]) : '';
    }

    /**
     * @param  array{rows: list<array<string, mixed>>, total: int}  $encontrado
     * @param  array<string, mixed>  $extra
     */
    protected function responderPagina(array $encontrado, ?int $porPagina = SearchInput::PER_PAGE, array $extra = []): never
    {
        $this->responder([
            'status' => true,
            'data' => $encontrado['rows'],
            'total' => $encontrado['total'],
            'paginas' => $porPagina === null ? 1 : max(1, (int) ceil($encontrado['total'] / $porPagina)),
        ] + $extra);
    }

    /**
     * @param  array<string, mixed>  $respuesta
     */
    protected function responder(array $respuesta): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        die();
    }

    protected function descargar(Spreadsheet $libro, string $archivo): never
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$archivo.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        die();
    }

    /** La entidad, con el correo del módulo de Planeación. */
    protected function entidad(): Issuer
    {
        return Issuer::current(Database::mysqli())->withEmail((string) (getEntidadModulo(9)['correo'] ?? ''));
    }

    /**
     * Los firmantes de Firmas pdf en la fecha del documento.
     *
     * @return list<Signatory>
     */
    protected function firmantes(int $firma, int|string $consecutivo, string $fecha): array
    {
        $documento = ['firma' => $firma, 'consecutivo' => $consecutivo, 'fecha' => $fecha];
        setFirmaPdf($documento);

        return array_values(array_map(Signatory::fromSignedDocumentRow(...), getFirmaPdf($documento)));
    }

    protected function ahora(string $formato): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($formato);
    }

    /**
     * @param  array<string, array<string, mixed>>  $botones
     * @param  array<string, mixed>  $extra
     */
    private function pagina(string $accion, int $tipo, string $vista, string $script, array $botones, array $extra): void
    {
        $this->view->getView($this, 'Planeacion/Procesos/'.static::VISTAS.'/'.$vista, $extra + [
            'botones' => $botones,
            'titulo_pagina' => static::TITULO,
            'nombre_tipo_pagina' => $accion,
            'tipo_pagina' => $tipo,
            'cargando' => true,
            'vue' => true,
            'js' => 'Planeacion/Procesos/'.$script.'.js',
        ], true);
    }
}
