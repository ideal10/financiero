<?php

namespace App\Http\Controllers\Parametrizacion\Mipg;

use AMS\Payroll;
use App\Database;
use Modules\Mipg\Entidad\EntidadForm;
use Modules\Mipg\Entidad\EntidadRecorder;
use Modules\Mipg\Entidad\EntidadRepository;
use Modules\Mipg\InvalidParametroMipg;
use RuntimeException;

/**
 * Parametrización › MIPG › Entidad: the data of the entity, its providers of
 * contributions and the e-mail of each module, in one screen. The operator of
 * the payroll sheet is kept in AMS. Replaces mipg-infoEntidad.php, which was
 * deleted. Permissions: r to open, w to save.
 */
class EntidadController extends PantallaMipgController
{
    protected const string OPTION = 'parametrizacion/mipg/entidad';

    protected const string LEGACY_OPTION = 'mipg-infoEntidad';

    public function index(): void
    {
        $this->requirePermission('r');

        $data['editable'] = $this->can('w');
        $data['botones'] = [
            'guardar' => ['mostrar' => $data['editable'], 'funcion' => 'save()'],
            'ventana' => ['mostrar' => true, 'url' => URL.self::MODULE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
            'atras' => ['mostrar' => true, 'url' => URL.self::MODULE_URL],
        ];
        $data['titulo_pagina'] = 'Entidad';
        $data['nombre_tipo_pagina'] = '';
        $data['tipo_pagina'] = 1;
        $data['cargando'] = true;
        $data['vue'] = true;
        $data['js'] = 'Parametrizacion/Mipg/entidad.js';
        $this->view->getView($this, 'Parametrizacion/Mipg/Entidad/entidad', $data, true);
    }

    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $repository = $this->repository();
        $settings = $repository->settings();
        $operator = $this->currentOperator();
        $this->respond([
            'status' => true,
            'entidad' => $settings,
            'operador' => $operator ?? '',
            'ams_responde' => $operator !== null,
            'departamentos' => $repository->departments(),
            'municipios' => $repository->municipalities($settings['department']),
        ]);
    }

    /**
     * POST departamento.
     */
    public function getMunicipios(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->repository()->municipalities($this->text('departamento'))]);
    }

    /**
     * POST buscar: part of the name or the document.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->repository()->thirdParties($this->text('buscar'))]);
    }

    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $form = EntidadForm::fromInput($_POST);
            (new EntidadRecorder(Database::mysqli()))->save(
                $form,
                $this->audit(),
                $form->operator === '' ? '' : ($this->currentOperator() ?? ''),
                $this->changeOperator(...),
            );
        } catch (InvalidParametroMipg $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Datos de la entidad guardados.']);
    }

    /**
     * Null without a connection to AMS, because it does not answer
     * (ApiException) or its AMS_* settings are missing: the rest of the
     * screen works without it.
     */
    private function currentOperator(): ?string
    {
        try {
            return (string) ((new Payroll())->getPayrollOperatorSetting()['payroll_operator'] ?? '');
        } catch (RuntimeException) {
            return null;
        }
    }

    /**
     * @throws InvalidParametroMipg
     */
    private function changeOperator(string $operator): void
    {
        try {
            (new Payroll())->updatePayrollOperatorSetting($operator);
        } catch (RuntimeException) {
            throw new InvalidParametroMipg('No se guardó nada: AMS no pudo actualizar el operador de planilla.');
        }
    }

    private function repository(): EntidadRepository
    {
        return new EntidadRepository(Database::connection());
    }
}
