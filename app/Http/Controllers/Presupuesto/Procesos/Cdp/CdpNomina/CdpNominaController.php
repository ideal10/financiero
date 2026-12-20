<?php

namespace App\Http\Controllers\Presupuesto\Procesos\Cdp\CdpNomina;

use App\Http\Controllers\Controller;
use Exception;

class CdpNominaController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (empty($_SESSION)) {
            header("location: ".URL);
            die();
        }
    }
    public function crear()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/presupuesto/procesos/cdp/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/principal/modulo/presupuesto-ccpet"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/presupuesto/procesos/cdp/nomina/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/presupuesto/procesos/cdp/menu"],
            ];
            $data['titulo_pagina'] = "CDP de nómina";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "ccpet";
            $data['js'] = "/Presupuesto/Procesos/Cdp/cdp_nomina.js";
            $this->view->getView($this, "cdp-nomina-crear", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }
    /* crear */
    public function get()
    {
        if (!empty($_SESSION)) {
            $arrResponse = [
                "tiposDeMovimiento" => $this->model->get_tiposDeMovimiento(),
                "solicitudes" => $this->model->get_solicitudes()
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
    public function dataSolicitud()
    {
        if (!empty($_SESSION)) {
            $nomina = $_POST['nomina'];
            $vigenCDP = $_POST['vigencia'];
            $arrResponse = [
                "dataSolicitud" => $this->model->get_data_solicitud($nomina, $vigenCDP)
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
    public function obtenerFuentes()
    {
        if (!empty($_SESSION)) {
            $tipoGasto = $_POST['tipoGasto'];
            $proyecto = $_POST['proyecto'];
            $programatico = $_POST['programatico'];
            $cuentaPresu = $_POST['cuentaPresu'];
            $meta = $_POST['meta'];
            $arrResponse = [
                "dataFuentes" => $this->model->get_data_fuentes($tipoGasto, $proyecto, $programatico, $cuentaPresu, $meta)
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getSaldosLote()
    {
        if (!empty($_SESSION) && !empty($_POST)) {
            $items = json_decode($_POST['items'], true);
            if (!is_array($items)) {
                echo json_encode(["status" => false, "msg" => "Formato inválido"], JSON_UNESCAPED_UNICODE);
                die();
            }

            $model  = $this->model;
            $salida = [];

            foreach ($items as $it) {
                $p = $it['parametros'] ?? [];

                $saldoParametros = [
                    "cuenta"           => strClean($p['rubro']                ?? ''),
                    "fuente"           => strClean($p['fuente']               ?? ''),
                    "tipo_presupuesto" => intval($p['tipo_presupuesto']       ?? 1),
                    "dependencia"      => strClean($p['seccion_presupuestal'] ?? ''),
                    "medio_pago"       => "CSF",
                    "vig_gasto"        => 1,
                    "bpin"             => strClean($p['bpin']                 ?? ''),
                    "indicador"        => strClean($p['indicador']            ?? ''),
                    "vigencia"         => strClean($p['vigenCDP']             ?? ''),
                    "meta"             => '',
                ];

                $salida[] = [
                    "clave" => $it['clave'] ?? '',
                    "saldo" => $model->saldoRubroGastoCcpetCache($saldoParametros),
                ];
            }

            echo json_encode(["status" => true, "data" => $salida], JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        if (!empty($_SESSION)) {
            $data = json_decode($_POST['data'], true);
            $cab = [
                "fecha" => $data['fecha'],
                "vigencia" => $data['vigencia'],
                "solicitud" => $data['solicitud'],
                "solicitante" => $data['solicitante'],
                "objeto" => $data['objeto'],
                "valor" => $data['valor']
            ];
            $itemsR = $data['itemsR'];
            $itemsG = $data['itemsG'];
            try {
                $this->model->beginTransaction();
                $id = $this->model->insert_cab($cab, $itemsR, $itemsG);

                if (!($id > 0)) {
                    $arrResponse = [ "status" => false, "msg" => "Error en guardado!"];
                } else {
                    $arrResponse = [ "status" => true, "msg" => "Guardado exitoso!", "id" => $id];
                }
                $this->model->commit();
            } catch (Exception $e) {
                $this->model->rollback();
                $arrResponse = [ "status" => false, "msg" => "Error en guardado!" ,"error" => $e->getMessage()];
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
