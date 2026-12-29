<?php

namespace App\Http\Controllers\Almacen\Movimientos;

use Modules\Almacen\Adquisiciones\InvalidPaa;
use Modules\Almacen\Adquisiciones\PaaStore;
use Modules\Almacen\SolicitudPaa\DatosModificacionPaa;
use Modules\Almacen\SolicitudPaa\DatosSolicitudCertificado;
use Modules\Almacen\SolicitudPaa\SolicitantePaa;
use Modules\Almacen\SolicitudPaa\SolicitudPaa;
use Modules\Almacen\SolicitudPaa\TipoSolicitudPaa;

/**
 * Almacén > Movimientos > Plan anual de adquisiciones > Solicitudes: the
 * user's own requests to certify or to modify an entry of the plan. The
 * logic lives in Modules\Almacen\SolicitudPaa.
 */
class SolicitudPaaController extends PantallaSolicitudPaaController
{
    private const string OPTION = 'almacen/movimientos/solicitud-paa/buscar';

    private const string TITLE = 'Solicitudes del plan anual de adquisiciones';

    private const int ENTRIES_SHOWN = 50;

    private const int PRODUCTS_SHOWN = 50;

    protected function option(): string
    {
        return self::OPTION;
    }

    protected function requesterId(): ?int
    {
        return $this->userId();
    }

    protected function isEditable(SolicitudPaa $request): bool
    {
        return $request->status->isOpen() && $this->canWrite();
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => $this->canWrite(), 'url' => $this->url('crear')],
            'ventana' => ['mostrar' => true, 'url' => URL.'/inve-principal'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('buscar')],
        ];
        $this->render('buscar', self::TITLE, 'Buscar', 3, $data);
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => $this->url('crear')],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => $this->url('buscar')],
            'ventana' => ['mostrar' => true, 'url' => URL.'/inve-principal'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('crear')],
            'atras' => ['mostrar' => true, 'url' => $this->url('buscar')],
        ];
        $this->render('crear', self::TITLE, 'Crear', 1, $data);
    }

    public function ver(string $id): void
    {
        $this->requirePermission('r');

        $request = $this->repository()->find((int) $id, $this->requesterId());
        $isEditable = $request !== null && $this->isEditable($request);
        $data['botones'] = [
            'nuevo' => ['mostrar' => $this->canWrite(), 'url' => $this->url('crear')],
            'guardar' => ['mostrar' => $isEditable, 'funcion' => 'save()'],
            'anular' => ['mostrar' => $isEditable, 'funcion' => 'anular()'],
            'buscar' => ['mostrar' => true, 'url' => $this->url('buscar')],
            'ventana' => ['mostrar' => true, 'url' => URL.'/inve-principal'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->url('ver/'.(int) $id)],
            'pdf' => ['mostrar' => $request !== null, 'funcion' => 'solicitudPdf()'],
            'atras' => ['mostrar' => true, 'url' => $this->url('buscar')],
        ];
        $data['id'] = (int) $id;
        $data['tipo_solicitud'] = $request?->type->value ?? '';
        $data['editable'] = $isEditable;
        $this->render('ver', self::TITLE, 'Visualizar', 2, $data);
    }

    /**
     * What a new request needs.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'fecha' => $this->now()->format('Y-m-d'), 'vigencias' => $this->catalog()->fiscalYears(), ...$this->formOptions()]);
    }

    /**
     * POST vigencia and buscar: the active entries to choose from.
     */
    public function getPaas(): void
    {
        $this->requirePermission('w', json: true);

        $year = $this->text('vigencia');
        $isOpen = in_array($year, $this->catalog()->fiscalYears(), true);
        $this->respond(['status' => true, 'data' => $isOpen ? $this->repository()->entries($year, $this->text('buscar'), self::ENTRIES_SHOWN) : []]);
    }

    /**
     * POST id: the entry chosen, with its codes and balance.
     */
    public function getPaa(): void
    {
        $this->requirePermission('w', json: true);

        $entry = $this->entries()->find((int) $this->text('id'));
        if ($entry === null || $entry->status !== PaaStore::ACTIVE) {
            $this->respond(['status' => false, 'msg' => 'El PAA no existe o está anulado.']);
        }
        $this->respond(['status' => true, ...$this->entryData($entry)]);
    }

    /**
     * POST buscar: the UNSPSC classes and products with that code or name.
     */
    public function getProductos(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->searchProducts($this->text('buscar'), self::PRODUCTS_SHOWN)]);
    }

    /**
     * POST type and plan_id, or id to edit that request, with the fields of
     * DatosSolicitudCertificado::fromInput() or
     * DatosModificacionPaa::fromInput(), and employee_document and
     * employee_position, who asks for it. `repetido` in the answer means it
     * is saved when the user confirms it (accepts_existing).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $id = (int) $this->text('id');
        $data = $this->text('type') === TipoSolicitudPaa::Modification->value ? DatosModificacionPaa::fromInput($_POST) : DatosSolicitudCertificado::fromInput($_POST);
        try {
            $employee = SolicitantePaa::fromEmployee($this->staff()->findEmployee($this->text('employee_document'), (int) $this->text('employee_position')));
            if ($id === 0) {
                $saved = $this->requests()->create((int) $this->text('plan_id'), $data, $employee, $this->audit());
                $this->respond(['status' => true, 'msg' => "Creada la solicitud {$saved['number']}. Queda pendiente de aprobación.", 'id' => $saved['id']]);
            }
            $this->requests()->update($id, $data, $employee, $this->audit());
        } catch (InvalidPaa $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage(), 'repetido' => $e->isRepeated]);
        }

        $this->respond(['status' => true, 'msg' => 'Cambios guardados. Queda pendiente de aprobación.', 'id' => $id]);
    }

    /**
     * POST id.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $request = $this->requests()->annul((int) $this->text('id'), $this->audit());
        } catch (InvalidPaa $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Anulada la solicitud {$request->number}."]);
    }
}
