<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ReversionLiquidacion\InvalidReversion;
use Modules\Tesoreria\ReversionLiquidacion\Liquidacion;
use Modules\Tesoreria\ReversionLiquidacion\NuevaReversion;
use Modules\Tesoreria\ReversionLiquidacion\ReversionRecorder;
use Modules\Tesoreria\ReversionLiquidacion\ReversionRepository;
use Modules\Tesoreria\ReversionLiquidacion\ReversionSearch;
use Modules\Tesoreria\ReversionLiquidacion\TipoLiquidacion;

/**
 * Tesorería > Reversión liquidación ingresos internos, otros tributos and
 * recaudo transferencia: crear, buscar and ver. The three screens are the
 * same but for the liquidation they reverse; each subclass names its
 * TipoLiquidacion. They replace the legacy controllers of the same names and
 * their Reversion*Model, which were deleted. The logic lives in
 * Modules\Tesoreria\ReversionLiquidacion; this controller only reads the
 * request and answers.
 */
abstract class ReversionLiquidacionController extends Controller
{
    private const string SCRIPT = 'Tesoreria/Recaudos/reversion_liquidacion.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.$this->type()->menuOption());
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /** The liquidation the screen reverses. */
    abstract protected function type(): TipoLiquidacion;

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => $this->url('crear')],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => checkPermiso('r', $this->type()->menuOption()), 'url' => $this->url('buscar')],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('crear')],
        ];
        $this->render('crear', 'Crear', 1, $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->type()->menuOption()), 'url' => $this->url('crear')],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('buscar')],
        ];
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * @param  string  $consecutivo  the liquidation's number
     */
    public function ver(string $consecutivo): void
    {
        $this->requirePermission('r');

        $number = (int) $consecutivo;
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->type()->menuOption()), 'url' => $this->url('crear')],
            'buscar' => ['mostrar' => true, 'url' => $this->url('buscar')],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('ver/'.$number)],
            'atras' => ['mostrar' => true, 'url' => $this->url('buscar')],
        ];
        $data['consecutivo'] = $number;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * The user's lock date, which Crear checks before saving as the legacy screen did.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'fecha_bloqueo' => (string) getFechaBlock($this->userDocument())]);
    }

    /**
     * POST texto, pagina, por_pagina: one page of the liquidations Crear may reverse.
     */
    public function getLiquidaciones(): void
    {
        $this->requirePermission('w', json: true);

        $search = ReversionSearch::fromInput($_POST);
        $result = $this->repository()->pending($this->type(), $search);
        $this->respond([
            'status' => true,
            'data' => array_map(fn (Liquidacion $liquidation): array => $liquidation->toArray(), $result['rows']),
            'total' => $result['total'],
            'paginas' => $search->pages($result['total']),
        ]);
    }

    /**
     * POST liquidacion: the lines of the liquidation chosen in Crear.
     */
    public function getLineas(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['liquidacion' => 'required|integer|min:1']);

        $this->respond(['status' => true, 'lineas' => $this->repository()->lines($this->type(), (int) $input['liquidacion'])]);
    }

    /**
     * POST liquidacion, fecha, concepto.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $concept = is_scalar($_POST['concepto'] ?? null) ? (string) $_POST['concepto'] : '';
        $connection = Database::mysqli();
        try {
            // The legacy model cleaned the voucher's concept with replaceChar(strClean()).
            $reversal = NuevaReversion::fromInput($_POST, replaceChar(strClean($concept)));
            (new ReversionRecorder($connection))->record(
                $this->type(),
                $reversal,
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
                $this->audit(),
            );
        } catch (InvalidReversion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => 'No se guardó la reversión: '.$e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Reversión realizada con éxito', 'consecutivo' => $reversal->liquidation]);
    }

    /**
     * POST texto, fecha_inicial, fecha_final, pagina, por_pagina: one page of the reversed liquidations.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = ReversionSearch::fromInput($_POST);
        $result = $this->repository()->search($this->type(), $search);
        $this->respond([
            'status' => true,
            'data' => $result['rows'],
            'total' => $result['total'],
            'paginas' => $search->pages($result['total']),
        ]);
    }

    /**
     * POST liquidacion: the reversal as Ver shows it and its neighbors.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['liquidacion' => 'required|integer|min:0']);

        $number = (int) $input['liquidacion'];
        $repository = $this->repository();
        $reversal = $repository->find($this->type(), $number);
        $neighbors = $repository->neighbors($this->type(), $number);
        if ($reversal === null) {
            $this->respond(['status' => false, 'msg' => "La liquidación {$number} no existe o no está reversada.", 'vecinos' => $neighbors]);
        }

        $this->respond(['status' => true, 'reversion' => $reversal->toArray(), 'vecinos' => $neighbors]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = $this->type()->title();
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $data['url_base'] = $this->url('');
        $data['liquidacion'] = $this->type()->label();
        $data['tipo_comprobante'] = $this->type()->reversalVoucherType();
        $this->view->getView($this, 'Tesoreria/Recaudos/ReversionLiquidacion/'.$view, $data, true);
    }

    private function url(string $path): string
    {
        return URL.'/'.$this->type()->baseUrl().'/'.$path;
    }

    /**
     * Who reverses, from where and when, under this screen's menu option.
     */
    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][$this->type()->menuOption()] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function repository(): ReversionRepository
    {
        return new ReversionRepository(Database::connection());
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, $this->type()->menuOption())) {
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
