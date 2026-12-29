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

    private const string TITLE = 'Aprobar solicitudes del plan anual de adquisiciones';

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

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/inve-principal'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('buscar')],
        ];
        $this->render('buscar', self::TITLE, 'Buscar', 3, $data);
    }

    public function ver(string $id): void
    {
        $this->requirePermission('r');

        $request = $this->repository()->find((int) $id, null);
        $canWrite = $this->canWrite();
        $certificate = $request === null ? null : $this->repository()->certificate($request);
        $data['botones'] = [
            'guardar' => ['mostrar' => $canWrite && $certificate !== null && ! $certificate['annulled'], 'funcion' => 'guardarCertificado()'],
            'anular' => ['mostrar' => $canWrite && $request !== null && $request->status->isOpen(), 'funcion' => 'anular()'],
            'buscar' => ['mostrar' => true, 'url' => $this->url('buscar')],
            'ventana' => ['mostrar' => true, 'url' => URL.'/inve-principal'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('ver/'.(int) $id)],
            'pdf' => ['mostrar' => $request?->certificateId !== null, 'funcion' => 'certificado()'],
            'atras' => ['mostrar' => true, 'url' => $this->url('buscar')],
        ];
        $data['id'] = (int) $id;
        $data['tipo_solicitud'] = $request?->type->value ?? '';
        $data['editable'] = false;
        $data['puede_revisar'] = $canWrite;
        $this->render('ver', self::TITLE, 'Visualizar', 2, $data);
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
