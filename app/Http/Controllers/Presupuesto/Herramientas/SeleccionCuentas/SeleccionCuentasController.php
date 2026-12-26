<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Herramientas\SeleccionCuentas;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Connection;
use Modules\Presupuesto\SeleccionCuentas\AuxiliaresCuenta;
use Modules\Presupuesto\SeleccionCuentas\CatalogoCuentasQuery;
use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;
use Modules\Presupuesto\SeleccionCuentas\CuentaCatalogo;
use Modules\Presupuesto\SeleccionCuentas\CuentasSeleccionadasSpreadsheet;
use Modules\Presupuesto\SeleccionCuentas\InvalidSeleccionCuentas;
use Modules\Presupuesto\SeleccionCuentas\SeleccionCuentasRecorder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Herramientas > Catálogo de cuentas de gastos / ingresos para
 * uso de la entidad: por dependencia, marca las cuentas del CCPET con las
 * que trabaja la entidad, crea sus cuentas auxiliares y exporta las
 * marcadas. Las dos pantallas solo cambian de catálogo (catalogo()).
 * Reemplaza SeleccionCuentasGastosController, SeleccionCuentasIngresosController
 * y sus modelos; la lógica está en Modules\Presupuesto\SeleccionCuentas
 * (ver docs/es/presupuesto/seleccion-cuentas.md).
 */
abstract class SeleccionCuentasController extends Controller
{
    /** La opción del menú (Clasificadores presupuestales), que lleva los permisos. */
    private const string OPTION = 'presupuesto/herramientas/clasificadores/menu';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/herramientas/clasificadores/menu');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    abstract protected function catalogo(): CatalogoPresupuestal;

    /**
     * GET buscar: la pantalla.
     */
    public function buscar(): void
    {
        $this->requirePermission('w');
        $catalogo = $this->catalogo();

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.$this->baseUrl().'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            'atras' => ['mostrar' => true, 'url' => URL.'/presupuesto/herramientas/clasificadores/menu'],
        ];
        $data['titulo_pagina'] = 'Catálogo de cuentas de '.$catalogo->nombre().' para uso de la entidad';
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Herramientas/SeleccionCuentas/seleccion_cuentas_buscar.js';
        $data['catalogo'] = $catalogo->value;
        $this->view->getView($this, 'Presupuesto/Herramientas/SeleccionCuentas/buscar', $data, true);
    }

    /**
     * POST: las dependencias y si el usuario puede cambiar el catálogo.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond([
            'status' => true,
            'dependencias' => $this->query()->dependencias(),
            'puede_editar' => (bool) checkPermiso('w', self::OPTION),
        ]);
    }

    /**
     * POST dependencia: las cuentas del catálogo que ve la dependencia.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('r', json: true);
        $dependencia = $this->texto('dependencia', 3);
        if ($dependencia === '') {
            $this->respond(['status' => false, 'msg' => 'Seleccione la dependencia.']);
        }

        $this->respond([
            'status' => true,
            'cuentas' => array_map(fn (CuentaCatalogo $c): array => $c->toArray(), $this->query()->cuentas($this->catalogo(), $dependencia)),
        ]);
    }

    /**
     * POST codigo y dependencia: los auxiliares de la cuenta y si son por CPC.
     */
    public function getAuxiliares(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, ...$this->query()->auxiliares($this->catalogo(), $this->texto('codigo', 100), $this->texto('dependencia', 3))]);
    }

    /**
     * POST buscar y pagina: una página de los grupos CPC de servicios.
     */
    public function getCpc(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, ...$this->query()->cpc($this->texto('buscar', 100), (int) ($_POST['pagina'] ?? 1), 25)]);
    }

    /**
     * POST dependencia, rubro y seleccionada (1/0): marca o desmarca la cuenta.
     */
    public function marcar(): void
    {
        $this->requirePermission('w', json: true);
        $this->intentar(fn () => $this->recorder()->marcar(
            $this->catalogo(),
            $this->texto('dependencia', 3),
            $this->texto('rubro', 120),
            $this->texto('seleccionada', 1) === '1',
            (string) ($_SESSION['usuario'] ?? ''),
            $this->auditContext(),
            $this->auditName(),
        ), 'Cuenta actualizada.');
    }

    /**
     * POST codigo, dependencia, cpc y auxiliares[n][codigo_auxiliar|nombre]:
     * reemplaza los auxiliares de la cuenta.
     */
    public function guardarAuxiliares(): void
    {
        $this->requirePermission('w', json: true);
        $this->intentar(fn () => $this->recorder()->guardarAuxiliares(
            $this->catalogo(),
            AuxiliaresCuenta::fromInput($_POST, $this->catalogo()),
            $this->auditContext(),
            $this->auditName(),
        ), 'Cuentas auxiliares guardadas.');
    }

    /**
     * GET excel?dependencia=: las cuentas marcadas de la dependencia.
     */
    public function excel(): void
    {
        $this->requirePermission('r');
        $dependencia = mb_substr(trim((string) ($_GET['dependencia'] ?? '')), 0, 3);
        $excel = new CuentasSeleccionadasSpreadsheet(
            Issuer::current(Database::mysqli()),
            $this->catalogo(),
            $dependencia,
            $this->query()->seleccionadas($this->catalogo(), $dependencia),
            $this->now('d/m/Y H:i'),
            Branding::logoPath(),
        );
        $spreadsheet = $excel->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$excel->fileName().'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function intentar(callable $cambio, string $mensaje): never
    {
        try {
            $cambio();
        } catch (InvalidSeleccionCuentas $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            error_log('Catálogo de cuentas para uso de la entidad: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->respond(['status' => false, 'msg' => 'Ha ocurrido un error, inténtelo de nuevo.']);
        }

        $this->respond(['status' => true, 'msg' => $mensaje]);
    }

    private function baseUrl(): string
    {
        return '/presupuesto/herramientas/seleccion-cuentas-'.$this->catalogo()->value.'/';
    }

    private function texto(string $clave, int $largo): string
    {
        $valor = $_POST[$clave] ?? '';

        return is_scalar($valor) ? mb_substr(trim((string) $valor), 0, $largo) : '';
    }

    private function query(): CatalogoCuentasQuery
    {
        return new CatalogoCuentasQuery($this->db());
    }

    private function recorder(): SeleccionCuentasRecorder
    {
        return new SeleccionCuentasRecorder($this->db(), $this->query());
    }

    private function auditContext(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            $this->now('Y-m-d H:i:s'),
        );
    }

    /** El `auditoria.nombre_funcion`: el nombre de la pantalla. */
    private function auditName(): string
    {
        return 'Catálogo de cuentas de '.$this->catalogo()->nombre().' para uso de la entidad';
    }

    private function now(string $format): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($format);
    }

    private function db(): Connection
    {
        return Database::connection();
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, self::OPTION)) {
            return;
        }

        if ($json) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }

        header('location: '.URL);
        die();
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
