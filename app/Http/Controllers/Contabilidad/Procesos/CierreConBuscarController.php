<?php

namespace App\Http\Controllers\Contabilidad\Procesos;

use App\Audit\AuditContext;
use App\Database;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Cierre\CierreRepository;
use Modules\Contabilidad\Cierre\CierreSearch;
use Modules\Contabilidad\Comprobante\ComprobanteChanges;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteRepository;
use Throwable;

/**
 * The closings with a Buscar (Cierre de resultados and Cierre de costos): the
 * vouchers of their type and undoing one, which deletes it, as in the legacy
 * cont-buscaCierreResultados.php and cont-buscaCierreCostos.php.
 */
abstract class CierreConBuscarController extends CierreController
{
    private const string VOUCHERS_OPTION = 'contabilidad/procesos/comprobantes/buscar';

    /** The type of the vouchers of the closing. */
    abstract protected function voucherType(): int;

    abstract protected function searchTitle(): string;

    /**
     * A row opens its voucher in Comprobantes, for who may see them.
     */
    public function buscar(): void
    {
        $type = (string) $this->voucherType();
        $vouchers = new ComprobanteRepository(Database::connection(), new ComprobanteReader(Database::mysqli()));
        $this->page($this->searchTitle(), 'buscar.js', $this->toolbar()->windows(URL.'/cont-principal'), [
            'titulo' => $this->searchTitle(),
            'ruta' => 'Contabilidad/Procesos/'.basename(static::legacyPath(), '.php'),
            'tipo' => $type,
            'categoria' => checkPermiso('r', self::VOUCHERS_OPTION) ? (string) $vouchers->category($type) : '',
        ]);
    }

    /**
     * POST the filters (see CierreSearch::fromInput()): one page of the
     * vouchers and how many there are in each status.
     */
    public function busqueda(): void
    {
        $this->requirePermission(json: true);
        $search = CierreSearch::fromInput($_POST);
        $closings = new CierreRepository(Database::connection(), $this->voucherType());
        ['rows' => $rows, 'pagination' => $pagination] = $closings->search($search);
        $this->respond([
            'status' => true,
            'data' => $rows,
            'total' => $pagination->total,
            'paginas' => $pagination->totalPages(),
            'estados' => (object) $closings->statusTotals($search),
        ]);
    }

    /**
     * Deshacer: POST numero; deletes the voucher and its lines.
     */
    public function deshacer(): void
    {
        $this->requirePermission(json: true);
        $number = (string) filter_input(INPUT_POST, 'numero', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        try {
            $error = (new ComprobanteChanges(Database::mysqli(), Database::connection()))
                ->delete((string) ($_SESSION['cedulausu'] ?? ''), (string) $this->voucherType(), $number, $this->auditContext());
        } catch (Throwable $e) {
            error_log($this->option().': '.$e->getMessage());
            $error = 'No se pudo deshacer el cierre.';
        }

        $this->respond(['status' => $error === null, 'msg' => $error ?? "Se borró el comprobante de cierre {$number}."]);
    }

    /**
     * Who is acting, from where and when, for the audit log; null when the
     * menu option is not in the session.
     */
    private function auditContext(): ?AuditContext
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];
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
}
