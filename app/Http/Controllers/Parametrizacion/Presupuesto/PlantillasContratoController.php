<?php

namespace App\Http\Controllers\Parametrizacion\Presupuesto;

use App\Http\Controllers\Controller;
use Modules\Contratacion\PlantillaContrato;
use Modules\Contratacion\PlantillaContratoLibrary;
use Modules\Contratacion\InvalidPlantillaContrato;

/**
 * Parametrización > Presupuesto > Plantillas de contratos: each tenant
 * uploads, downloads and removes its own Word templates for the contract
 * registration documents. The logic lives in App\Contracting.
 */
class PlantillasContratoController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:parametrizacion/presupuesto/plantillas-contrato');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function plantillas(): void
    {
        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/para-principal'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/parametrizacion/presupuesto/plantillas-contrato'],
        ];
        $data['titulo_pagina'] = 'Plantillas de contratos';
        $data['nombre_tipo_pagina'] = '';
        $data['tipo_pagina'] = 1;
        $data['modulo'] = 'para';
        $data['vue'] = true;
        $data['js'] = '/Parametrizacion/Presupuesto/plantillas_contrato.js';
        $this->view->getView($this, 'Parametrizacion/Presupuesto/PlantillasContrato/plantillas', $data, true);
    }

    public function getData(): void
    {
        $this->respond([
            'plantillas' => PlantillaContratoLibrary::current()->all(),
            'tamano_maximo' => PlantillaContratoLibrary::MAX_BYTES,
        ]);
    }

    public function save(): void
    {
        $template = PlantillaContrato::tryFrom((string) ($_POST['plantilla'] ?? ''));
        if ($template === null) {
            $this->respond(['status' => false, 'msg' => 'Plantilla no válida.']);
        }

        try {
            PlantillaContratoLibrary::current()->store($template, $_FILES['archivo'] ?? []);
        } catch (InvalidPlantillaContrato $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Plantilla guardada.']);
    }

    public function delete(): void
    {
        $template = PlantillaContrato::tryFrom((string) ($_POST['plantilla'] ?? ''));
        if ($template === null) {
            $this->respond(['status' => false, 'msg' => 'Plantilla no válida.']);
        }

        PlantillaContratoLibrary::current()->remove($template);
        $this->respond(['status' => true, 'msg' => 'Plantilla eliminada.']);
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
