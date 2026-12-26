<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ReversionLiquidacion\InvalidReversion;
use Modules\Tesoreria\ReversionLiquidacion\Liquidacion;
use Modules\Tesoreria\ReversionLiquidacion\NuevaReversion;
use Modules\Tesoreria\ReversionLiquidacion\ReversionAnnulment;
use Modules\Tesoreria\ReversionLiquidacion\ReversionPdf;
use Modules\Tesoreria\ReversionLiquidacion\ReversionRecorder;
use Modules\Tesoreria\ReversionLiquidacion\ReversionRepository;
use Modules\Tesoreria\ReversionLiquidacion\ReversionSearch;
use Modules\Tesoreria\ReversionLiquidacion\ReversionSpreadsheet;
use Modules\Tesoreria\ReversionLiquidacion\TipoLiquidacion;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Reversión liquidación ingresos internos, otros tributos and
 * recaudo transferencia: crear, buscar and ver. The three screens are the
 * same but for the liquidation they reverse; each subclass names its
 * TipoLiquidacion. The logic lives in Modules\Tesoreria\ReversionLiquidacion;
 * this controller only reads the request and answers.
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
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $data['vigencias'] = $this->repository()->fiscalYears($this->type());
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
            // Sale cuando la reversión cargada se puede anular.
            'anular' => ['mostrar' => (bool) checkPermiso('d', $this->type()->menuOption()), 'nombre' => 'Anular reversión', 'evento' => 'v-if="objDocumento && objDocumento.can_annul" @click', 'funcion' => 'anularReversion()'],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => $this->url("buscar?documento={$number}")],
        ];
        $data['consecutivo'] = $number;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * POST buscar: las liquidaciones que se pueden reversar, para la ventana de Crear.
     */
    public function getLiquidaciones(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond([
            'status' => true,
            'data' => array_map(static fn (Liquidacion $liquidation): array => $liquidation->toArray(), $this->repository()->pending($this->type(), $this->input('buscar'))),
        ]);
    }

    /**
     * POST liquidacion: la elegida en Crear, con su detalle.
     */
    public function getLiquidacion(): void
    {
        $this->requirePermission('w', json: true);

        $number = (int) $this->input('liquidacion');
        $repository = $this->repository();
        $liquidation = $repository->pendingLiquidation($this->type(), $number);
        if ($liquidation === null) {
            $this->respond(['status' => false, 'msg' => "La liquidación {$number} no está pendiente: no se puede reversar."]);
        }

        $this->respond([
            'status' => true,
            'liquidacion' => [...$liquidation->toArray(), 'lines' => $repository->lines($this->type(), $number)],
            'letras' => $this->inWords($liquidation->value),
        ]);
    }

    /**
     * POST liquidacion y fecha: el asiento que quedaría y si el periodo está
     * abierto, o por qué no se puede reversar. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            $draft = NuevaReversion::draft($_POST);
            $preview = (new ReversionRecorder($connection))->preview($this->type(), $draft->liquidation, $draft->date);
        } catch (InvalidReversion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $draft->date),
            'cuenta_deficit' => $preview['deficit_account'],
            'comprobante' => array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $preview['lines']),
        ]);
    }

    /**
     * POST liquidacion, fecha, concepto.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            $reversal = NuevaReversion::fromInput($_POST);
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

        $this->respond(['status' => true, 'msg' => "Se reversó la liquidación {$reversal->liquidation}.", 'consecutivo' => $reversal->liquidation]);
    }

    /**
     * POST liquidacion: anula su reversión y la deja otra vez pendiente.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        $connection = Database::mysqli();
        $number = (int) $this->input('liquidacion');
        try {
            (new ReversionAnnulment($connection))->annul(
                $this->type(),
                $number,
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
                $this->audit(),
            );
        } catch (InvalidReversion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => 'No se anuló la reversión: '.$e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se anuló la reversión: la liquidación {$number} quedó pendiente de recaudo."]);
    }

    /**
     * POST los filtros (ver ReversionSearch::fromInput()): una página de las reversadas.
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
            'valor' => $result['amount'],
            'estados' => ['R' => ['count' => $result['total'], 'amount' => $result['amount']]],
            'paginas' => $search->pages($result['total']),
        ]);
    }

    /**
     * POST los filtros de la última búsqueda: todas sus páginas en un Excel.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = ReversionSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new ReversionSpreadsheet(
            Issuer::current(Database::mysqli()),
            $this->type(),
            $search,
            $this->repository()->search($this->type(), $search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ReversionSpreadsheet::fileName($this->type()).'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST liquidacion: la reversión como la muestra Ver, con sus vecinas.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = (int) $this->input('liquidacion');
        $repository = $this->repository();
        $reversal = $repository->find($this->type(), $number);
        if ($reversal === null) {
            $this->respond(['status' => false, 'msg' => "La liquidación {$number} no existe o no está reversada."]);
        }

        $this->respond([
            'status' => true,
            'documento' => [
                ...$reversal->toArray(),
                'can_annul' => checkPermiso('d', $this->type()->menuOption())
                    && (new PeriodoCerrado(Database::mysqli()))->isOpenFor($this->userDocument(), $reversal->date !== '' ? $reversal->date : $reversal->liquidation->date),
            ],
            'letras' => $this->inWords($reversal->liquidation->value),
            'vecinos' => $repository->neighbors($this->type(), $number),
        ]);
    }

    /**
     * POST liquidacion.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $reversal = $this->repository()->find($this->type(), (int) $this->input('liquidacion'));
        if ($reversal === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        $number = $reversal->liquidation->number;
        $pdf = new ReversionPdf(
            Issuer::current(Database::mysqli()),
            $this->type(),
            $reversal,
            $this->inWords($reversal->liquidation->value),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            (new DocumentSigners(Database::connection()))->of($this->type()->signedDocument(), $number, $reversal->date),
        );
        $pdf->render()->Output("reversion_liquidacion_{$number}.pdf", 'I');
        die();
    }

    private function inWords(float $amount): string
    {
        return convertir($amount).' PESOS M/CTE';
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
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
        $data['cargando'] = true;
        $data['js'] = self::SCRIPT;
        $data['url_base'] = $this->url('');
        $data['url_liquidacion'] = URL.'/'.$this->type()->liquidationUrl();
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
