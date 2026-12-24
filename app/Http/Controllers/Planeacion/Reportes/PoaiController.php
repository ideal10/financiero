<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Reportes;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Planeacion\Poai\FiltrosPoai;
use Modules\Planeacion\Poai\InvalidPoai;
use Modules\Planeacion\Poai\Poai;
use Modules\Planeacion\Poai\PoaiPdf;
use Modules\Planeacion\Poai\PoaiQuery;
use Modules\Planeacion\Poai\PoaiSpreadsheet;
use Modules\Planeacion\Poai\ProyectoPoai;
use Modules\Planeacion\Poai\RenglonPoai;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Planeación > Reportes > POAI, en pantalla, PDF y Excel. La lógica está en
 * Modules\Planeacion\Poai (ver docs/es/planeacion/poai.md).
 */
final class PoaiController extends Controller
{
    private const string OPCION = 'planeacion/reportes/poai/buscar';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:planeacion/reportes/poai/buscar');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    public function buscar(): void
    {
        $this->exigir();
        $this->view->getView($this, 'Planeacion/Reportes/Poai/poai', [
            'botones' => [
                'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/planeacion'],
                'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPCION],
                'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
                'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            ],
            'titulo_pagina' => Poai::TITULO,
            'nombre_tipo_pagina' => 'Reporte',
            'tipo_pagina' => 3,
            'modulo' => 'plan',
            'cargando' => true,
            'vue' => true,
            'js' => 'Planeacion/Reportes/poai.js',
        ], true);
    }

    /**
     * POST: los planes activos con sus vigencias.
     */
    public function getPlanes(): void
    {
        $this->exigir(json: true);
        $this->responderCon(fn (): array => ['planes' => $this->query()->planes(), 'vigencia' => (int) $this->ahora('Y')]);
    }

    /**
     * POST los filtros (FiltrosPoai::fromInput()): los proyectos con sus
     * recursos, los totales, los avisos y las opciones de los filtros.
     */
    public function getDatos(): void
    {
        $this->exigir(json: true);
        $this->responderCon(function (): array {
            $poai = $this->query()->poai(FiltrosPoai::fromInput($_POST));
            $opciones = static fn (array $lista): array => array_map(
                static fn (int|string $codigo, string $nombre): array => ['codigo' => (string) $codigo, 'nombre' => $nombre],
                array_keys($lista),
                array_values($lista),
            );

            return [
                'proyectos' => array_map(self::proyecto(...), $poai->proyectos()),
                'metas' => $poai->metas(),
                'total' => $poai->total(),
                'avisos' => $poai->avisos,
                'opciones' => array_map($opciones, $poai->opciones),
            ];
        });
    }

    /**
     * GET con los filtros y el modo (resumido o detallado) en la URL.
     */
    public function pdf(): void
    {
        $this->exigir();
        $poai = $this->pedido();
        date_default_timezone_set('America/Bogota');
        (new PoaiPdf(
            $this->entidad(),
            $poai,
            self::detallado(),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->ahora('d/m/Y H:i'),
        ))->build()->render()->Output($poai->nombreArchivo('pdf'), 'I');
        die();
    }

    /**
     * GET con los filtros y el modo (resumido o detallado) en la URL.
     */
    public function excel(): void
    {
        $this->exigir();
        $poai = $this->pedido();
        $libro = (new PoaiSpreadsheet($this->entidad(), $poai, self::detallado(), $this->ahora('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$poai->nombreArchivo('xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * @return array<string, mixed>
     */
    private static function proyecto(ProyectoPoai $proyecto): array
    {
        $datos = $proyecto->datos();

        return [
            'id' => $datos->proyecto,
            'bpin' => $datos->bpin,
            'objeto' => $datos->objeto,
            'dependencia' => $datos->nombreDependencia,
            'linea' => $datos->linea(),
            'sector' => "{$datos->sector} - {$datos->nombreSector}",
            'programa' => "{$datos->programa} - {$datos->nombrePrograma}",
            'subprograma' => "{$datos->subprograma} - {$datos->nombreSubprograma}",
            'total' => $proyecto->total(),
            'renglones' => array_map(static fn (RenglonPoai $renglon): array => [
                'meta' => $renglon->meta,
                'nombre_meta' => $renglon->nombreMeta,
                'producto' => "{$renglon->producto} - {$renglon->nombreProducto}",
                'actividades' => $renglon->actividades,
                'indicador' => $renglon->indicador,
                'nombre_indicador' => $renglon->nombreIndicador,
                'unidad' => $renglon->unidad,
                'linea_base' => Poai::cantidad($renglon->lineaBase),
                'cuatrienio' => Poai::cantidad($renglon->cuatrienio),
                'programado' => Poai::cantidad($renglon->programado),
                'fuente' => $renglon->fuente,
                'nombre_fuente' => $renglon->nombreFuente,
                'medio_pago' => $renglon->medioPago,
                'valor' => $renglon->valor,
            ], $proyecto->renglones),
        ];
    }

    /** El modo en que se pidió el archivo. */
    private static function detallado(): bool
    {
        return ($_GET['modo'] ?? '') === 'detallado';
    }

    private function pedido(): Poai
    {
        try {
            return $this->query()->poai(FiltrosPoai::fromInput($_GET));
        } catch (InvalidPoai $error) {
            http_response_code(422);
            die(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
    }

    private function query(): PoaiQuery
    {
        return new PoaiQuery(Database::connection());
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
            $respuesta = ['status' => true, ...$leer()];
        } catch (InvalidPoai $error) {
            $respuesta = ['status' => false, 'msg' => $error->getMessage()];
        } catch (Throwable $error) {
            error_log('POAI: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $respuesta = ['status' => false, 'msg' => 'No se pudo leer el POAI, inténtelo de nuevo.'];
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
