<?php

namespace App\Http\Controllers\ServiciosPublicos\Procesos;

use App\Http\Controllers\Controller;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CargueLecturasController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:servicios-publicos/procesos/cargue-lecturas/buscar');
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
                "buscar" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/cargue-lecturas/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/cargue-lecturas/crear"],
            ];
            $data['titulo_pagina'] = "Ingreso lecturas";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/cargue_lecturas.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/CargueLecturas/cargue-lecturas-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excelPlantilla()
    {
        if (!empty($_SESSION)) {
            $data['titulo_pagina'] = "PLANTILLA CARGUE DE LECTURAS";
            $data['modulo'] = "SERVICIOS PUBLICOS";
            $data['nombre_archivo'] = "plantilla_cargue_lecturas_ruta_".$_POST['ruta_id'];
            $data['data'] = $_POST['data_usuarios'];
            $this->view->getView($this, "ServiciosPublicos/Procesos/CargueLecturas/cargue-lecturas-formato-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/cargue-lecturas/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/cargue-lecturas/buscar"],
                "excel" => ["mostrar" => true,"funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Ingreso lecturas";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/cargue_lecturas.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/CargueLecturas/cargue-lecturas-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (!empty($_SESSION)) {
            $data['titulo_pagina'] = "LECTURAS DEL PERIODO $_POST[periodo]";
            $data['modulo'] = "SERVICIOS PUBLICOS";
            $data['nombre_archivo'] = "listado_lecturas";
            $data['data'] = [
                "data_lecturas" => $_POST['data_lecturas']
            ];

            $this->view->getView($this, "ServiciosPublicos/Procesos/CargueLecturas/cargue-lecturas-excel-buscar", $data, true);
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
                "rutas" => selectAllRutas()
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function generaRuta()
    {
        if (!empty($_SESSION)) {
            $rutaId = $_POST['ruta_id'];
            $request = $this->model->selectUsuariosRuta($rutaId);
            $arrResponse = [
                "usuarios" => $request
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        if (!empty($_SESSION)) {
            $arrUsuarios = json_decode($_POST['data_usuarios'], true);

            foreach ($arrUsuarios as $item) {
                $erroresUsuarios = validator()->validate([
                    "lectura_actual" => "min=0; Lectura actual",
                    "consumo_actual" => "min=0; Consumo actual",
                ], $item)->getErrors();
            }

            if (!empty($erroresUsuarios)) {
                error("Por favor, revise los campos", $erroresUsuarios);
            }

            $corteProximo = $this->model->insertLecturas($arrUsuarios);

            $idFuncion = getIdFuncionAuditoria('srv_funciones', 'Lecturas');
            insertAuditoria("srv_auditoria", "id_srv_funciones", $idFuncion, "Crear", $corteProximo);

            $arrResponse = ["status" => true, "msg" => "Lecturas cargadas con exito"];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function carguePlantilla()
    {
        if (!empty($_SESSION)) {
            $tmpfname = $_FILES['file']['tmp_name'];
            $excelReader = IOFactory::createReaderForFile($tmpfname);
            $excelObj = $excelReader->load($tmpfname);
            $hojaDatos = $excelObj->getSheet(0);
            $lastRowFormatos = $hojaDatos->getHighestRow();
            $arrLecturas = [];

            for ($i = 4; $i <= $lastRowFormatos ; $i++) {
                $consumo = 0;

                //Valida si existe y traer su cliente id
                $codigoUsuario = $hojaDatos->getCell("A$i")->getValue();
                $id = $this->model->getUsuarioId($codigoUsuario);

                if ($id == null) {
                    error("Código de usuario $codigoUsuario no ha sido encontrado");
                }

                //validar que no sea negativo y calcular consumo
                $lecturaActual = $hojaDatos->getCell("G$i")->getValue();
                if ($lecturaActual < 0) {
                    error("La lectura del código de usuario $codigoUsuario es negativa");
                }

                $lecturaAnterior = $this->model->getLecturaAnterior($id);

                if ($lecturaActual >= $lecturaAnterior) {
                    $consumo = $lecturaActual - $lecturaAnterior;
                } elseif ($lecturaActual < $lecturaAnterior) {
                    $consumo = $lecturaActual;
                }

                $arrLecturas[] = [
                    "id" => $id,
                    "lectura_actual" => $lecturaActual,
                    "consumo_actual" => $consumo,
                ];
            }

            $corteProximo = $this->model->insertLecturas($arrLecturas);

            $idFuncion = getIdFuncionAuditoria('srv_funciones', 'Lecturas');
            insertAuditoria("srv_auditoria", "id_srv_funciones", $idFuncion, "Crear", $corteProximo);

            $arrResponse = ["status" => true, "msg" => "Lecturas cargadas con exito"];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataBuscar()
    {
        if (!empty($_SESSION)) {
            $arrResponse = [
                "rutas" => selectAllRutas(),
                "periodos_liquidados" => getPeriodosLiquidados(),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getLecturas()
    {
        if (!empty($_SESSION)) {
            $periodoId = $_POST['periodo_id'];
            $rutaId = $_POST['ruta_id'];

            $arrPromedios = getCalculaPromedioUltimas7Lecturas($periodoId);
            $arrLecturas = $this->model->getLecturasPorRuta($periodoId, $rutaId);

            foreach ($arrLecturas as $key => $lectura) {
                $resultPromedio = array_filter($arrPromedios, fn ($promedio) => $promedio['id_cliente'] == $lectura['id']);

                $resultPromedio = reset($resultPromedio);
                $arrLecturas[$key]['promedio'] = $resultPromedio['promedio_consumo'];
            }

            $arrResponse = [
                "lecturas" => $arrLecturas
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }
}
