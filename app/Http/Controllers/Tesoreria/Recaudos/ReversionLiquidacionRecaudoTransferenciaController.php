<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Http\Controllers\Controller;

class ReversionLiquidacionRecaudoTransferenciaController extends Controller
{
    private $request;
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/liquidaciones/reversion-liquidacion-recaudo-transferencia/crear');
        if (empty($_SESSION)) {
            header("location: " . URL);
            die();
        }
        $raw = file_get_contents('php://input');
        $this->request = json_decode($raw, true);
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear()
    {
        if (checkPermiso("w")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true, "funcion" => "save()"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/tesoreria/recaudos/reversion-liquidacion-recaudo-transferencia/crear']
            ];
            $data['titulo_pagina'] = 'Reversion liquidación recaudos transferencia';
            $data['nombre_tipo_pagina'] = 'Crear';
            $data['tipo_pagina'] = 1;
            $data['modulo'] = 'teso';
            $data['vue'] = true;
            $data['js'] = '/Tesoreria/Recaudos/reversion_liquidacion_recaudo_transferencia.js';
            $this->view->getView($this, "Tesoreria/Recaudos/reversion-liquidacion-recaudo-transferencia-crear", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    /* Métodos API: añade aquí setData(), getData(), etc. */
    public function getDatosInicialesCrear()
    {
        $arrResponse = [
            "fecha_bloqueo" => getFechaBlock($_SESSION['cedulausu'])
        ];

        echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
    }

    public function getLiquidaciones()
    {
        $search = strClean($this->request['search']);
        $limitePagina = $this->request['limite_pagina'];
        $paginaActual = $this->request['pagina_actual'];
        $result = $this->model->getAllLiquidacionesPendientes($paginaActual, $limitePagina, $search);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    public function getDetalleLiquidacion()
    {
        $id = (int) $this->request['id'];
        $data = $this->model->getDetalleLiquidacionById($id);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function save()
    {
        $cabecera = $this->request['cabecera'];
        $request = $this->model->insertReversionOtrosTributos($cabecera, (string) ($_SESSION['cedulausu'] ?? ""));
        echo json_encode($request, JSON_UNESCAPED_UNICODE);
    }
}
