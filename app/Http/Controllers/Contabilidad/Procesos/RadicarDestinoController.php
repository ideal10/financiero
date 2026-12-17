<?php

namespace App\Http\Controllers\Contabilidad\Procesos;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;
use Modules\Contabilidad\DestinoCompra\BudgetCommitmentRepository;
use Modules\Contabilidad\DestinoCompra\InvalidPurchaseDestination;
use Modules\Contabilidad\DestinoCompra\PurchaseDestinationCatalog;
use Modules\Contabilidad\DestinoCompra\PurchaseDestinationEditor;
use Modules\Contabilidad\DestinoCompra\PurchaseDestinationRepository;
use Modules\Contabilidad\DestinoCompra\PurchaseDestinationScreen;
use Modules\Contabilidad\DestinoCompra\PurchaseDestinationSearch;
use Modules\Contabilidad\DestinoCompra\PurchaseDestinationSpreadsheet;
use App\Audit\AuditContext;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Procesos > Radicar destino de compra: Buscar, Crear and Ver.
 * The pages only read the request and answer the JSON their scripts read;
 * the data and the rules live in Modules\Contabilidad\DestinoCompra.
 */
class RadicarDestinoController extends Controller
{
    /** The menu option the screens hang from, which carries their permissions. */
    private const string OPTION = 'contabilidad/procesos/radicar-destino/buscar';

    /** @var array<string, mixed> */
    private array $request;

    public function __construct()
    {
        parent::__construct();
        $this->middleware('menu:contabilidad/procesos/radicar-destino/buscar');
        $input = !empty($_POST) ? $_POST : json_decode((string) file_get_contents('php://input'), true);
        $this->request = is_array($input) ? $input : [];
    }

    public function crear()
    {
        if (checkPermiso("w", "contabilidad/procesos/radicar-destino/buscar")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true, "funcion" => "save()"],
                "buscar" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/buscar'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/crear'],
                "anular" => ["mostrar" => false]
            ];
            $data['titulo_pagina'] = 'Radicar destino de compra';
            $data['nombre_tipo_pagina'] = 'Crear';
            $data['tipo_pagina'] = 1;
            $data['modulo'] = 'cont';
            $data['vue'] = true;
            $data['js'] = '/Contabilidad/Procesos/radicar_destino.js';
            $this->view->getView($this, "Contabilidad/Procesos/RadicarDestino/radicar-destino-crear", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "contabilidad/procesos/radicar-destino/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/crear'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/buscar'],
                "excel" => ["mostrar" => true, "funcion" => "exportExcel()"],
            ];
            $data['titulo_pagina'] = 'Radicar destino de compra';
            $data['nombre_tipo_pagina'] = 'Buscar';
            $data['tipo_pagina'] = 3;
            $data['modulo'] = 'cont';
            $data['vue'] = true;
            $data['js'] = '/Contabilidad/Procesos/radicar_destino_buscar.js';
            $this->view->getView($this, "Contabilidad/Procesos/RadicarDestino/radicar-destino-buscar", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function ver(string $id = '')
    {
        if (checkPermiso("r", "contabilidad/procesos/radicar-destino/buscar")) {
            $arrParams = explode(",", $id);
            $intId = intval($arrParams[0]);

            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/crear'],
                "guardar" => ["mostrar" => true, "funcion" => "update()"],
                "buscar" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/buscar'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/ver/' . $id],
                "anular" => ["mostrar" => true,"funcion" => "anularRadicado($intId)"],
                "atras" => ["mostrar" => true, "url" => URL . '/contabilidad/procesos/radicar-destino/buscar'],
            ];
            $data['titulo_pagina'] = 'Radicar destino de compra';
            $data['nombre_tipo_pagina'] = 'Ver';
            $data['tipo_pagina'] = 2;
            $data['modulo'] = 'cont';
            $data['vue'] = true;
            $data['js'] = '/Contabilidad/Procesos/radicar_destino.js';
            $data['consecutivo'] = $intId;
            $this->view->getView($this, "Contabilidad/Procesos/RadicarDestino/radicar-destino-ver", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    /**
     * POST data: the Buscar filters as JSON (see
     * PurchaseDestinationSearch::fromInput()); every filing they find, as an
     * Excel file.
     */
    public function excelBuscar(): void
    {
        if (!checkPermiso("r", "contabilidad/procesos/radicar-destino/buscar")) {
            header("location: " . URL);
            die();
        }

        $input = json_decode(is_string($_POST['data'] ?? null) ? $_POST['data'] : '{}', true);
        $search = PurchaseDestinationSearch::fromInput(is_array($input) ? $input : [])->allRows();
        $connection = Database::mysqli();
        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new PurchaseDestinationSpreadsheet(
            Issuer::current($connection),
            $search,
            (new PurchaseDestinationRepository($connection))->search($search)['rows'],
            date('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . PurchaseDestinationSpreadsheet::FILE_NAME . '"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * The purchase destinations and withholdings Crear offers.
     */
    public function getDataCreate(): void
    {
        $this->requirePermission('r');
        $catalog = new PurchaseDestinationCatalog(Database::mysqli());
        $this->respond(PurchaseDestinationScreen::options($catalog->destinations(), $catalog->withholdings()));
    }

    /**
     * id: the filing as Ver shows it, with the options and every filing id.
     */
    public function getDataView(): void
    {
        $this->requirePermission('r');
        $id = (int) PurchaseDestinationScreen::text($this->request, 'id');
        if ($id <= 0) {
            $this->respond(['status' => false, 'msg' => 'Identificador no válido.']);
        }

        $connection = Database::mysqli();
        $filings = new PurchaseDestinationRepository($connection);
        $filing = $filings->read($id, (new BudgetCommitmentRepository($connection))->budgetChartVersion());
        if ($filing === null) {
            $this->respond(['status' => false, 'msg' => 'El radicado no fue encontrado.']);
        }

        $catalog = new PurchaseDestinationCatalog($connection);
        $this->respond(PurchaseDestinationScreen::filing($filing, $catalog->destinations(), $catalog->withholdings(), $filings->ids()));
    }

    /**
     * vigencia, txt_search, pagina_actual and limite_pagina: a page of the
     * RPs that can still be filed.
     */
    public function getDataRps(): void
    {
        $this->requirePermission('r');
        $perPage = $this->request['limite_pagina'] ?? 25;
        $perPage = is_numeric($perPage) && (int) $perPage > 0 ? (int) $perPage : null;
        $result = (new BudgetCommitmentRepository(Database::mysqli()))->pickable(
            PurchaseDestinationScreen::text($this->request, 'vigencia'),
            PurchaseDestinationScreen::text($this->request, 'txt_search'),
            max(1, (int) PurchaseDestinationScreen::text($this->request, 'pagina_actual')),
            $perPage,
        );
        $this->respond(PurchaseDestinationScreen::pickerPage($result['rows'], $result['pagination']));
    }

    /**
     * rp and vigencia: the RP and its budget lines, or why it cannot be filed.
     */
    public function getDataRp(): void
    {
        $this->requirePermission('r');
        try {
            $result = $this->editor()->commitment(
                (int) PurchaseDestinationScreen::text($this->request, 'rp'),
                PurchaseDestinationScreen::text($this->request, 'vigencia'),
            );
        } catch (InvalidPurchaseDestination $e) {
            $this->respond(['status' => false, ...($e->alreadyFiled ? ['ya_radicado' => true] : []), 'msg' => $e->getMessage()]);
        }

        $this->respond(PurchaseDestinationScreen::commitment($result['commitment'], $result['lines']));
    }

    /**
     * cuenta, sector, destino and seccion: the debit accounts a budget line
     * can post to.
     */
    public function getDataCuentasDebito(): void
    {
        $this->requirePermission('r');
        $this->respond(PurchaseDestinationScreen::debitAccounts((new PurchaseDestinationCatalog(Database::mysqli()))->debitAccounts(
            PurchaseDestinationScreen::text($this->request, 'cuenta'),
            PurchaseDestinationScreen::text($this->request, 'sector'),
            PurchaseDestinationScreen::text($this->request, 'destino'),
            PurchaseDestinationScreen::text($this->request, 'seccion'),
        )));
    }

    /**
     * informacion_rp (vigencia, rp), detalle_rp, retenciones and
     * no_aplica_retenciones: files the purchase destination of the RP.
     */
    public function save(): void
    {
        $this->requirePermission('w');
        $header = is_array($this->request['informacion_rp'] ?? null) ? $this->request['informacion_rp'] : [];
        try {
            $id = $this->editor()->create(
                PurchaseDestinationScreen::text($header, 'vigencia'),
                (int) PurchaseDestinationScreen::text($header, 'rp'),
                PurchaseDestinationScreen::settings($this->request, 'id_cdpdetalle'),
                PurchaseDestinationScreen::withholdings($this->request),
                PurchaseDestinationScreen::noWithholdings($this->request),
                $this->auditContext(),
            );
        } catch (InvalidPurchaseDestination $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('Radicar destino de compra: ' . $e->getMessage());
            $this->respond(['status' => false, 'msg' => 'No fue posible guardar el registro.']);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha almacenado con éxito.', 'id' => $id]);
    }

    /**
     * id, detalle_rp, retenciones and no_aplica_retenciones: changes the
     * lines' destinations, postings and accounts and the withholdings.
     */
    public function update(): void
    {
        $this->requirePermission('u');
        $id = (int) PurchaseDestinationScreen::text($this->request, 'id');
        try {
            $this->editor()->update(
                $id,
                PurchaseDestinationScreen::settings($this->request, 'id'),
                PurchaseDestinationScreen::withholdings($this->request),
                PurchaseDestinationScreen::noWithholdings($this->request),
                $this->auditContext(),
            );
        } catch (InvalidPurchaseDestination $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('Radicar destino de compra: ' . $e->getMessage());
            $this->respond(['status' => false, 'msg' => 'No fue posible actualizar el registro.']);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha actualizado con éxito.', 'id' => $id]);
    }

    /**
     * The Buscar filters (see PurchaseDestinationSearch::fromInput()): one
     * page of the filings they find and its page buttons.
     */
    public function getDataSearch(): void
    {
        $this->requirePermission('r');
        $result = (new PurchaseDestinationRepository(Database::mysqli()))->search(PurchaseDestinationSearch::fromInput($this->request));
        $this->respond(['data' => $result['rows']] + $result['pagination']->toArray());
    }

    /**
     * id: annuls the filing.
     */
    public function anular(): void
    {
        $this->requirePermission('u');
        try {
            $this->editor()->annul((int) PurchaseDestinationScreen::text($this->request, 'id'), $this->auditContext());
        } catch (InvalidPurchaseDestination $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('Radicar destino de compra: ' . $e->getMessage());
            $this->respond(['status' => false, 'msg' => 'No fue posible anular el radicado.']);
        }

        $this->respond(['status' => true, 'msg' => 'El radicado ha sido anulado con éxito.']);
    }

    private function editor(): PurchaseDestinationEditor
    {
        $connection = Database::mysqli();

        return new PurchaseDestinationEditor(
            new PurchaseDestinationRepository($connection),
            new BudgetCommitmentRepository($connection),
            new PurchaseDestinationCatalog($connection),
        );
    }

    /**
     * Who is acting, from where and when, for the audit log; null when the
     * menu option is not in the session.
     */
    private function auditContext(): ?AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];
        if (($option['modulo'] ?? '') === '') {
            return null;
        }

        return new AuditContext(
            (int) $option['modulo'],
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    /**
     * The JSON endpoints answer nothing without the permission, as before.
     */
    private function requirePermission(string $permission): void
    {
        if (!checkPermiso($permission, self::OPTION)) {
            die();
        }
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
