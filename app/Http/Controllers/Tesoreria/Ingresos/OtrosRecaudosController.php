<?php

namespace App\Http\Controllers\Tesoreria\Ingresos;

use App\Http\Controllers\Controller;
use ExcelExportService;

class OtrosRecaudosController extends Controller
{
    protected $request; // Propiedad para guardar los datos que viene de Axios

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/ingresos/otros-recaudos/buscar');
        if (empty($_SESSION['cedulausu'])) {
            header("location: " . URL);
            exit;
        }
        $raw = file_get_contents('php://input');
        $this->request = json_decode($raw, true);
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear()
    {
        if (checkPermiso("w", "tesoreria/ingresos/otros-recaudos/buscar")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true, "funcion" => "save()"],
                "buscar" => ["mostrar" => true, "url" => URL . "/tesoreria/ingresos/otros-recaudos/buscar"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/cargo-adicional/crear"],
            ];
            $data['titulo_pagina'] = "Liquidación otros tributos";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "teso";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Ingresos/otros_recaudos.js";
            $this->view->getView($this, "Tesoreria/Ingresos/OtrosRecaudos/otros-recaudos-crear", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "tesoreria/ingresos/otros-recaudos/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . "/tesoreria/ingresos/otros-recaudos/crear"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/tesoreria/ingresos/otros-recaudos/buscar"],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Liquidación otros tributos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "teso";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Ingresos/otros_recaudos.js";
            $this->view->getView($this, "Tesoreria/Ingresos/OtrosRecaudos/otros-recaudos-buscar", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("u", "tesoreria/ingresos/otros-recaudos/buscar")) {
            $intId = intval($consecutivo);
            $request = $this->model->getOtroRecaudoById($intId);
            $fechaBloqueo = getFechaBlock($_SESSION['cedulausu']);
            $estado = !empty($request['cabecera']) && $request['cabecera']['estado'] == 'S' && $request['cabecera']['fecha'] > $fechaBloqueo;

            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . "/tesoreria/ingresos/otros-recaudos/crear"],
                "guardar" => ["mostrar" => false],
                "anular" => ["mostrar" => $estado, "funcion" => "anularRecaudo($intId)"],
                "buscar" => ["mostrar" => true, "url" => URL . "/tesoreria/ingresos/otros-recaudos/buscar"],
                "pdf" => ["mostrar" => true,"evento" => "onclick","funcion" => "mypop=window.open('".URL.'/tesoreria/ingresos/otros-recaudos/pdf/'.$consecutivo."','',''); mypop.focus();"],
                "otros_botones" => [
                    [
                        "mostrar" => true,
                        "titulo" => "Exportar factura",
                        "icono" => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!-- !Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path></svg>',
                        "evento" => "onclick",
                        "funcion" => "mypop=window.open('".URL.'/tesoreria/ingresos/otros-recaudos/factura-pdf/'.$consecutivo."','',''); mypop.focus();"
                    ]
                ],
            ];
            $data['titulo_pagina'] = "Liquidación otros tributos";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "teso";
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/Tesoreria/Ingresos/otros_recaudos.js";
            $this->view->getView($this, "Tesoreria/Ingresos/OtrosRecaudos/otros-recaudos-ver", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (checkPermiso("r", "tesoreria/ingresos/otros-recaudos/buscar")) {
            // 1. Leer los filtros enviados desde JS (exportarPost) en formato JSON
            $filtros = json_decode($_POST['data'] ?? '{}', true) ?: [];

            // 2. Reutilizar el mismo método del Modelo que usa el buscador, pero pasando
            //    $limitePagina = "" para traer TODOS los registros filtrados (sin paginación)
            $resultado = $this->model->getAllOtrosCobros("1", "", $filtros);
            $datos = $resultado['data'] ?? [];

            // 3. Generar y descargar el Excel con el servicio genérico (sin vista *-excel.php aparte)
            ExcelExportService::download([
                'archivo'  => 'listado_liquidacion_otros_tributos',
                'modulo'   => 'TESORERIA',
                'titulo'   => 'Liquidacion otros tributos',
                'columnas' => [
                    ['label' => 'Consecutivo',      'key' => 'id_recaudo'],
                    ['label' => 'Fecha de recaudo', 'key' => 'fecha'],
                    // 'format' => 'text' evita que cédulas/NIT largos se conviertan a notación científica
                    ['label' => 'Cedula / Nit',     'key' => 'tercero', 'format' => 'text'],
                    ['label' => 'Tercero',          'key' => 'nombre_tercero'],
                    // 'width' => 70 fija el ancho de esta columna; las demás usan AutoSize automáticamente
                    ['label' => 'Concepto',         'key' => 'concepto', 'width' => 70],
                    ['label' => 'Valor total',      'key' => 'valortotal'],
                    // Se puede pasar una función en 'key' para transformar códigos a texto legible
                    ['label' => 'Estado',           'key' => function ($item) {
                        if ($item['estado'] == 'S') {
                            return 'Pago pendiente';
                        }
                        if ($item['estado'] == 'P') {
                            return 'Pago realizado';
                        }
                        if ($item['estado'] == 'R') {
                            return 'Liquidacion reversada';
                        }
                        return 'Pago anulado';
                    }],
                ],
                'datos' => $datos,
            ]);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function pdf(string $identificador = '')
    {
        if (checkPermiso("r", "tesoreria/ingresos/otros-recaudos/buscar")) {

            $id = intval($identificador);
            $result = $this->model->getOtroRecaudoById($id);
            $data['titulo_pagina'] = "LIQUIDACIÓN DE OTROS RECAUDOS";
            $data['modulo'] = "TESORERIA";
            $data['nombre_archivo'] = "otro_recaudo_".$id;
            $data['data'] = $result;
            $data['consecutivo'] = $id;
            $this->view->getView($this, "Tesoreria/Ingresos/OtrosRecaudos/otros-recaudos-pdf", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function facturaPdf(string $identificador = '')
    {
        if (checkPermiso("r", "tesoreria/ingresos/otros-recaudos/buscar")) {
            $id = intval($identificador);
            $result = $this->model->getOtroRecaudoById($id);
            $data['titulo_pagina'] = "FACTURA DE LIQUIDACIÓN OTROS TRIBUTOS";
            $data['modulo'] = "TESORERIA";
            $data['nombre_archivo'] = "factura_venta_" . $id;
            $data['data'] = $result;
            $data['consecutivo'] = $id;
            $this->view->getView($this, "Tesoreria/Ingresos/OtrosRecaudos/otros-recaudos-factura-pdf", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }



    public function getDatosInicialesCrear()
    {
        $arrResponse = [
            "fecha_bloqueo" => getFechaBlock($_SESSION['cedulausu'])
        ];

        echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
    }

    public function getDataTercero()
    {
        $search = strClean($this->request['search']);
        $limitePagina = $this->request['limite_pagina'];
        $paginaActual = $this->request['pagina_actual'];

        $result = getPaginacionTerceros($limitePagina, $paginaActual, $search);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    public function getDataConceptosIngresos()
    {
        $search = strClean($this->request['search']);
        $limitePagina = $this->request['limite_pagina'];
        $paginaActual = $this->request['pagina_actual'];
        $result = $this->model->getAllConceptosIngresos($paginaActual, $limitePagina, $search);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    public function save()
    {
        $result = $this->model->insertOtrosCobros($this->request['cabecera'], $this->request['listado_conceptos_agregados'], $this->request['valor_total'], (string) $_SESSION['cedulausu']);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    public function getDatosBuscar()
    {
        $request = $this->model->getAllOtrosCobros($this->request['pagina_actual'], $this->request['limite_pagina'], $this->request['search']);
        echo json_encode($request, JSON_UNESCAPED_UNICODE);
    }

    public function anular()
    {
        $result = $this->model->setAnulaRecaudo($this->request['id'], (string) $_SESSION['cedulausu']);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    public function getDatosVisualizar()
    {
        $result = $this->model->getOtroRecaudoById($this->request['id']);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }
}
