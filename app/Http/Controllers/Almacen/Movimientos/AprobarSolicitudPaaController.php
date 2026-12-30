<?php

namespace App\Http\Controllers\Almacen\Movimientos;

use App\Database;
use Closure;
use Modules\Almacen\Adquisiciones\InvalidPaa;
use Modules\Almacen\Adquisiciones\TextoPaa;
use Modules\Almacen\SolicitudPaa\AprobacionPaaRecorder;

/**
 * Almacén > Movimientos > Plan anual de adquisiciones > Aprobar
 * solicitudes: the warehouse keeper reviews everybody's requests. Approving
 * one issues its certificate or modifies its entry. Only who is granted this
 * option approves; no other permission gives it.
 */
class AprobarSolicitudPaaController extends PantallaSolicitudPaaController
{
    /** Whoever is granted it is the warehouse keeper. */
    public const string OPTION = 'almacen/movimientos/aprobar-solicitud-paa/buscar';

    protected function option(): string
    {
        return self::OPTION;
    }

    protected function requesterId(): ?int
    {
        return null;
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->searchPage('Aprobar Solicitudes del PAA', $this->toolbar()->windows(URL.'/inve-principal'));
    }

    public function ver(string $id): void
    {
        $this->requirePermission('r');

        $request = $this->repository()->find((int) $id, null);
        $canWrite = $this->canWrite();
        $certificate = $request === null ? null : $this->repository()->certificate($request);
        $hasCertificate = $request?->certificateId !== null;
        $canReview = $canWrite && $request !== null && $request->status->isOpen();
        $this->page($canReview ? 'Aprobar Solicitud del PAA' : 'Ver Solicitud del PAA', 'ver.js', $this->toolbar()
            ->action('save', $canWrite && $certificate !== null && ! $certificate['annulled'])
            ->link('search', 'buscar')
            ->windows(URL.'/inve-principal')
            ->action('void', $canReview)
            ->menu('export', [
                ['key' => 'pdf', 'label' => 'PDF de la solicitud', 'icon' => 'pdf'],
                ['key' => 'certificado', 'label' => 'PDF del certificado', 'icon' => 'pdf'],
            ], $hasCertificate)
            ->custom('pdf', 'PDF de la solicitud', 'pdf', $request !== null && ! $hasCertificate)
            ->link('back', 'buscar?documento='.(int) $id), ['id' => (int) $id, 'editable' => false, 'puede_revisar' => $canWrite]);
    }

    /**
     * POST id and warehouse_codes, the certified codes that enter the
     * warehouse, separated by spaces.
     */
    public function aprobar(): void
    {
        $this->review(fn (AprobacionPaaRecorder $reviews): string => $reviews->approve((int) $this->text('id'), TextoPaa::codes($this->text('warehouse_codes')), $this->audit()));
    }

    /**
     * POST id and remark.
     */
    public function devolver(): void
    {
        $this->review(fn (AprobacionPaaRecorder $reviews): string => "Devuelta la solicitud {$reviews->returnToRequester((int) $this->text('id'), $this->text('remark'), $this->audit())->number}.");
    }

    /**
     * POST id, date and warehouse_codes: the date of the certificate it
     * issued and which of its codes enter the warehouse.
     */
    public function cambiarCertificado(): void
    {
        $this->review(function (AprobacionPaaRecorder $reviews): string {
            $reviews->changeCertificate((int) $this->text('id'), $this->text('date'), TextoPaa::codes($this->text('warehouse_codes')), $this->audit());

            return 'Cambios guardados en el certificado.';
        });
    }

    /**
     * POST id: closes a request nobody will correct.
     */
    public function anular(): void
    {
        $this->review(fn (): string => "Anulada la solicitud {$this->requests()->annul((int) $this->text('id'), $this->audit(), asReviewer: true)->number}.");
    }

    /**
     * POST id: the PDF of the certificate the request got. Only the
     * warehouse keeper has it; the requester has pdf(), the request's.
     */
    public function certificado(): void
    {
        $this->requirePermission('r');

        $certificateId = $this->requested()?->certificateId;
        if ($certificateId === null) {
            http_response_code(404);
            die();
        }
        $this->view->getView($this, 'Almacen/Movimientos/CertificadoPaa/certificado-paa-pdf', ['id' => $certificateId], true);
        die();
    }

    /**
     * @param  Closure(AprobacionPaaRecorder): string  $action  returns what to show
     */
    private function review(Closure $action): never
    {
        $this->requirePermission('w', json: true);

        try {
            $message = $action(new AprobacionPaaRecorder(Database::mysqli(), $this->catalog()));
        } catch (InvalidPaa $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => $message]);
    }
}
