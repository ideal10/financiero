<?php

namespace App\Http\Controllers\Contabilidad\Procesos;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;
use Modules\Contabilidad\DestinoCompra\RpRepository;
use Modules\Contabilidad\DestinoCompra\InvalidDestinoCompra;
use Modules\Contabilidad\DestinoCompra\DestinoCompraCatalog;
use Modules\Contabilidad\DestinoCompra\DestinoCompraEditor;
use Modules\Contabilidad\DestinoCompra\DestinoCompraPdf;
use Modules\Contabilidad\DestinoCompra\DestinoCompraRepository;
use Modules\Contabilidad\DestinoCompra\DestinoCompraScreen;
use Modules\Contabilidad\DestinoCompra\DestinoCompraSearch;
use Modules\Contabilidad\DestinoCompra\DestinoCompraSpreadsheet;
use App\Audit\AuditContext;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Toolbar;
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

    public function __construct()
    {
        parent::__construct();
        $this->middleware('menu:contabilidad/procesos/radicar-destino/buscar');
    }

    public function crear(): void
    {
        $this->requirePermission('w');
        $this->page('Crear Destino de Compra', 'crear.js', $this->toolbar()
            ->action('save')
            ->link('search', 'buscar')
            ->windows(URL.'/cont-principal'));
    }

    public function buscar(): void
    {
        $this->requirePermission('r');
        $this->page('Buscar Destinos de Compra', 'buscar.js', $this->toolbar()
            ->link('new', 'crear', $this->can('w'))
            ->windows(URL.'/cont-principal')
            ->menu('export', ['pdf', 'excel']));
    }

    /**
     * A filing. The script leaves in the toolbar only what it can do.
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');
        $this->page('Ver Destino de Compra', 'ver.js', $this->toolbar()
            ->link('new', 'crear', $this->can('w'))
            ->action('save', $this->can('u'))
            ->link('search', 'buscar')
            ->windows(URL.'/cont-principal')
            ->action('void', $this->can('u'))
            ->action('back'), ['id' => (int) $id]);
    }

    /**
     * POST the filters (see DestinoCompraSearch::fromInput()): one page of
     * the filings they find and how many there are in each status.
     */
    public function busqueda(): void
    {
        $this->requirePermission('r', json: true);
        $search = DestinoCompraSearch::fromInput($_POST);
        $filings = new DestinoCompraRepository(Database::mysqli());
        ['rows' => $rows, 'pagination' => $pagination] = $filings->search($search);
        $this->respond([
            'status' => true,
            'data' => $rows,
            'total' => $pagination->total,
            'paginas' => $pagination->totalPages(),
            'estados' => $filings->statusTotals($search),
        ]);
    }

    /**
     * POST the filters: the Excel of every filing they find.
     */
    public function excel(): void
    {
        $this->requirePermission('r');
        $search = DestinoCompraSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $connection = Database::mysqli();
        $spreadsheet = (new DestinoCompraSpreadsheet(
            Issuer::current($connection),
            $search,
            (new DestinoCompraRepository($connection))->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.DestinoCompraSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST the filters, as for the Excel: the PDF of every filing they find.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');
        $search = DestinoCompraSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $connection = Database::mysqli();
        (new DestinoCompraPdf(
            Issuer::current($connection),
            $search,
            (new DestinoCompraRepository($connection))->search($search)['rows'],
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
        ))->build()->render()->Output(DestinoCompraPdf::FILE_NAME, 'I');
        die();
    }

    /**
     * The purchase destinations and withholdings Crear offers.
     */
    public function getDataCreate(): void
    {
        $this->requirePermission('r', json: true);
        $catalog = new DestinoCompraCatalog(Database::connection());
        $this->respond(['status' => true] + DestinoCompraScreen::options($catalog->destinations(), $catalog->withholdings()));
    }

    /**
     * id: the filing as Ver shows it, with the options and every filing id.
     */
    public function getDataView(): void
    {
        $this->requirePermission('r', json: true);
        $id = (int) DestinoCompraScreen::text($_POST, 'id');
        if ($id <= 0) {
            $this->respond(['status' => false, 'msg' => 'Identificador no válido.']);
        }

        $connection = Database::mysqli();
        $filings = new DestinoCompraRepository($connection);
        $filing = $filings->read($id, (new RpRepository(Database::connection()))->budgetChartVersion());
        if ($filing === null) {
            $this->respond(['status' => false, 'msg' => 'El radicado no fue encontrado.']);
        }

        $catalog = new DestinoCompraCatalog(Database::connection());
        $this->respond(DestinoCompraScreen::filing($filing, $catalog->destinations(), $catalog->withholdings(), $filings->ids()));
    }

    /**
     * POST vigencia, search, pagina_actual and limite_pagina: a page of the
     * RPs that can still be filed.
     */
    public function getDataRps(): void
    {
        $this->requirePermission('r', json: true);
        $perPage = $_POST['limite_pagina'] ?? 25;
        $perPage = is_numeric($perPage) && (int) $perPage > 0 ? (int) $perPage : null;
        $result = (new RpRepository(Database::connection()))->pickable(
            DestinoCompraScreen::text($_POST, 'vigencia'),
            DestinoCompraScreen::text($_POST, 'search'),
            max(1, (int) DestinoCompraScreen::text($_POST, 'pagina_actual')),
            $perPage,
        );
        $this->respond(DestinoCompraScreen::pickerPage($result['rows'], $result['pagination']));
    }

    /**
     * rp and vigencia: the RP and its budget lines, or why it cannot be filed.
     */
    public function getDataRp(): void
    {
        $this->requirePermission('r', json: true);
        try {
            $result = $this->editor()->commitment(
                (int) DestinoCompraScreen::text($_POST, 'rp'),
                DestinoCompraScreen::text($_POST, 'vigencia'),
            );
        } catch (InvalidDestinoCompra $e) {
            $this->respond(['status' => false, ...($e->alreadyFiled ? ['ya_radicado' => true] : []), 'msg' => $e->getMessage()]);
        }

        $this->respond(DestinoCompraScreen::commitment($result['commitment'], $result['lines']));
    }

    /**
     * cuenta, sector, destino and seccion: the debit accounts a budget line
     * can post to.
     */
    public function getDataCuentasDebito(): void
    {
        $this->requirePermission('r', json: true);
        $this->respond(DestinoCompraScreen::debitAccounts((new DestinoCompraCatalog(Database::connection()))->debitAccounts(
            DestinoCompraScreen::text($_POST, 'cuenta'),
            DestinoCompraScreen::text($_POST, 'sector'),
            DestinoCompraScreen::text($_POST, 'destino'),
            DestinoCompraScreen::text($_POST, 'seccion'),
        )));
    }

    /**
     * POST vigencia, rp, detalle and retenciones (JSON, see
     * DestinoCompraScreen) and no_aplica_retenciones (1 or 0): files the
     * purchase destination of the RP.
     */
    public function save(): void
    {
        $this->requirePermission('w', json: true);
        try {
            $id = $this->editor()->create(
                DestinoCompraScreen::text($_POST, 'vigencia'),
                (int) DestinoCompraScreen::text($_POST, 'rp'),
                DestinoCompraScreen::settings(DestinoCompraScreen::text($_POST, 'detalle')),
                DestinoCompraScreen::withholdings(DestinoCompraScreen::text($_POST, 'retenciones')),
                DestinoCompraScreen::text($_POST, 'no_aplica_retenciones') === '1',
                $this->auditContext(),
            );
        } catch (InvalidDestinoCompra $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('Radicar destino de compra: ' . $e->getMessage());
            $this->respond(['status' => false, 'msg' => 'No fue posible guardar el registro.']);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha almacenado con éxito.', 'id' => $id]);
    }

    /**
     * POST id, detalle, retenciones and no_aplica_retenciones: changes the
     * lines' destinations, postings and accounts and the withholdings.
     */
    public function update(): void
    {
        $this->requirePermission('u', json: true);
        $id = (int) DestinoCompraScreen::text($_POST, 'id');
        try {
            $this->editor()->update(
                $id,
                DestinoCompraScreen::settings(DestinoCompraScreen::text($_POST, 'detalle')),
                DestinoCompraScreen::withholdings(DestinoCompraScreen::text($_POST, 'retenciones')),
                DestinoCompraScreen::text($_POST, 'no_aplica_retenciones') === '1',
                $this->auditContext(),
            );
        } catch (InvalidDestinoCompra $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('Radicar destino de compra: ' . $e->getMessage());
            $this->respond(['status' => false, 'msg' => 'No fue posible actualizar el registro.']);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha actualizado con éxito.', 'id' => $id]);
    }

    /**
     * id: annuls the filing.
     */
    public function anular(): void
    {
        $this->requirePermission('u', json: true);
        try {
            $this->editor()->annul((int) DestinoCompraScreen::text($_POST, 'id'), $this->auditContext());
        } catch (InvalidDestinoCompra $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('Radicar destino de compra: ' . $e->getMessage());
            $this->respond(['status' => false, 'msg' => 'No fue posible anular el radicado.']);
        }

        $this->respond(['status' => true, 'msg' => 'El radicado ha sido anulado con éxito.']);
    }

    private function editor(): DestinoCompraEditor
    {
        $connection = Database::mysqli();

        return new DestinoCompraEditor(
            new DestinoCompraRepository($connection),
            new RpRepository(Database::connection()),
            new DestinoCompraCatalog(Database::connection()),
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
     * @param  array<string, mixed>  $screen  what the script needs from the server
     */
    private function page(string $title, string $script, Toolbar $toolbar, array $screen = []): void
    {
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $title,
            'js' => 'Contabilidad/Procesos/RadicarDestino/'.$script,
            'acciones' => $toolbar->toArray(),
            'pantalla' => $screen,
        ], true);
    }

    private function toolbar(): Toolbar
    {
        return new Toolbar(URL.'/contabilidad/procesos/radicar-destino/');
    }

    private function can(string $permission): bool
    {
        return (bool) checkPermiso($permission, self::OPTION);
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if ($this->can($permission)) {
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
