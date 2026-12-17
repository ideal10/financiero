<?php

namespace App\Http\Controllers\ServiciosPublicos\Procesos;

use App\Http\Controllers\Controller;
use PhpOffice\PhpSpreadsheet\IOFactory;

class OrdenEntregaRutaController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:servicios-publicos/procesos/orden-entrega-ruta/crear');
        if (empty($_SESSION)) {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => false,"url" => URL."/servicios-publicos/procesos/usuarios/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/orden-entrega-ruta/crear"],
            ];
            $data['titulo_pagina'] = "Orden de entrega ruta";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/orden_entrega_ruta.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/OrdenEntregaRuta/orden-entrega-ruta-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excelPlantilla()
    {
        if (!empty($_SESSION)) {
            $data['titulo_pagina'] = "FORMATO ORDENAMIENTO DE RUTA ".$_POST['ruta_nombre'];
            $data['modulo'] = "SERVICIOS PUBLICOS";
            $data['nombre_archivo'] = "formato_ordenamiento_ruta_".$_POST['ruta_id'];
            $data['ruta_id'] = $_POST['ruta_id'];
            $this->view->getView($this, "ServiciosPublicos/Procesos/OrdenEntregaRuta/orden-entrega-ruta-formato", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (!empty($_SESSION)) {
            $data['titulo_pagina'] = "USUARIOS";
            $data['modulo'] = "SERVICIOS PUBLICOS";
            $data['nombre_archivo'] = "listado_usuarios";
            $data['data'] = [
                "data_usuarios" => $_POST['data_usuarios']
            ];

            $this->view->getView($this, "ServiciosPublicos/Procesos/Usuarios/usuarios-excel-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function getDataCrear()
    {
        if (!empty($_SESSION)) {
            $arrResponse = [
                "rutas" => selectAllRutas(),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getUsuariosRuta()
    {
        if (!empty($_SESSION)) {

            $rutaId = $_POST['ruta_id'];
            $arrResponse = [
                "listado_usuarios" => $this->model->getUsuariosPorRuta($rutaId),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        if (!empty($_SESSION)) {
            $dataUsuarios = json_decode($_POST['data_usuarios'], true);

            $request = $this->model->updateRutaUsuarios($dataUsuarios);

            if ($request == false) {
                error("Error al actualizar la secuencia de ruta de los usuarios");
            }

            $arrResponse = ["status" => true, "msg" => "Secuencia de ruta de usuarios actualizada con exito"];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function carguePlantilla()
    {
        if (!empty($_SESSION)) {
            $data = [];
            $error = false;
            $tmpfname = $_FILES['file']['tmp_name'];
            $excelReader = IOFactory::createReaderForFile($tmpfname);
            $excelObj = $excelReader->load($tmpfname);
            $hojaDatos = $excelObj->getSheet(0);
            $lastRowFormatos = $hojaDatos->getHighestRow();

            for ($i = 4; $i <= $lastRowFormatos ; $i++) {
                $codigoUsuario = $hojaDatos->getCell("A$i")->getValue(); //Valida existe cod usuario

                if ($this->model->existeCodUsuario($codigoUsuario) == 0) {
                    error("Código de usuario en la fila número $i no existe en el sistema");
                    break;
                }

                $secuenciaRuta = (float) $hojaDatos->getCell("B$i")->getValue(); //valida que sea número

                $arrTemp = [
                    "cod_usuario" => $codigoUsuario,
                    "secuencia_ruta" => $secuenciaRuta
                ];

                array_push($data, $arrTemp);
            }

            $request = $this->model->updateRutaUsuarios($data);

            if ($request == false) {
                error("Error al actualizar la secuencia de ruta de los usuarios");
            }

            $arrResponse = ["status" => true, "msg" => "Secuencia de ruta de usuarios actualizada con exito"];

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
