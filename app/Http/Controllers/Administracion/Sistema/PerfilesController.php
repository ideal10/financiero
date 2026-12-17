<?php

namespace App\Http\Controllers\Administracion\Sistema;

use App\Http\Controllers\Controller;
use HelperVarios;

class PerfilesController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:administracion/sistema/perfiles/buscar');
        if (!isset($_SESSION['login'])) {
            header('Location: '.URL);
            die();
        }
    }

    public function crear()
    {
        if (checkPermiso("w")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => checkPermiso("w"),"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/administracion/sistema/perfiles/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/administracion/sistema/perfiles/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/administracion/sistema/perfiles/buscar"],
            ];
            $data['titulo_pagina'] = "Perfiles";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['vue'] = 1;
            $data['modulo'] = "adm";
            $data['js'] = "Administracion/Sistema/perfiles.js";
            $this->view->getView($this, "Administracion/Sistema/Usuarios/perfiles-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $id = '')
    {
        if (checkPermiso("r")) {
            $intId = intval($id);
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/administracion/sistema/perfiles/crear"],
                "guardar" => ["mostrar" => checkPermiso("u"),"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/administracion/sistema/perfiles/buscar"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/administracion/sistema/perfiles/ver/$intId"],
                "atras" => ["mostrar" => true,"url" => URL."/administracion/sistema/perfiles/buscar"],
            ];
            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Perfiles";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['vue'] = 1;
            $data['modulo'] = "adm";
            $data['js'] = "Administracion/Sistema/perfiles.js";
            $this->view->getView($this, "Administracion/Sistema/Usuarios/perfiles-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/administracion/sistema/perfiles/crear"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/administracion/sistema/perfiles/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/inicio"],
            ];
            $data['titulo_pagina'] = "Perfiles";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['vue'] = 1;
            $data['modulo'] = "adm";
            $data['js'] = "Administracion/Sistema/perfiles.js";
            $this->view->getView($this, "Administracion/Sistema/Usuarios/perfiles-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function guardar()
    {
        if (checkPermiso("w")) {
            $data = json_decode(file_get_contents("php://input"), true);
            if (!empty($data)) {
                $errores = validator()->validate([
                    "nombre" => "required",
                    "estado" => "required",
                ], $data)->getErrors();

                if (!empty($errores)) {
                    $arrResponse = array("status" => false,"msg" => "Por favor, revise los campos.","errores" => $errores);
                } else {
                    $strNombre = strClean(ucfirst(strtolower($data['nombre'])));
                    $strDescripcion = strClean(ucfirst(strtolower($data['descripcion'])));
                    $intConsecutivo = intval($data['consecutivo']);
                    $intEstado = intval($data['estado']);
                    $arrPermisos = $data['permisos'];
                    $opcion = "";
                    if ($intConsecutivo == 0) {
                        $opcion = 1;
                        $request = $this->model->insertDatos($strNombre, $strDescripcion, $intEstado);
                        $intConsecutivo = $request;
                    } else {
                        if (checkPermiso("u")) {
                            $opcion = 2;
                            $request = $this->model->updateDatos($intConsecutivo, $strNombre, $strDescripcion, $intEstado);
                        }
                    }
                    if ($request !== "existe" && $request > 0) {
                        $this->model->insertPermisos($intConsecutivo, $arrPermisos['data']);

                        // Modulo de auditoria

                        $strEstado = ($intEstado == 1) ? 'Activo' : 'Inactivo';

                        $cabecera = [
                            "Nombre|$strNombre",
                            "Descripción|$strDescripcion",
                            "Consecutivo|$intConsecutivo",
                            "Estado|$strEstado",
                        ];

                        $infoDetalle = [];

                        $bool = function ($v) {
                            return ($v === true || $v === 1 || $v === '1' || $v === 'true') ? 'SI' : 'NO';
                        };

                        $algTrue = function ($r, $w, $u, $d) {
                            foreach ([$r, $w, $u, $d] as $v) {
                                if ($v === true || $v === 1 || $v === '1' || $v === 'true') {
                                    return true;
                                }
                            }
                            return false;
                        };

                        $limpiar = function ($txt) {
                            return trim(str_replace(['|', "\r", "\n", "\t"], ' ', (string)$txt));
                        };

                        $fila = function ($modulo, $cabecera, $opcion, $r, $w, $u, $d) use ($bool, $limpiar) {
                            return implode('|', [
                                $limpiar($modulo),
                                $limpiar($cabecera),
                                $limpiar($opcion),
                                $bool($r), $bool($w), $bool($u), $bool($d),
                            ]);
                        };

                        $modulos = $arrPermisos['data'] ?? ($arrPermisos['Permisos']['data'] ?? []);

                        foreach ($modulos as $modulo) {

                            $nomModulo = $modulo['nombre'] ?? '';

                            // Modulo
                            if ($algTrue(
                                $modulo['r'] ?? false,
                                $modulo['w'] ?? false,
                                $modulo['u'] ?? false,
                                $modulo['d'] ?? false
                            )) {
                                $infoDetalle[] = $fila(
                                    $nomModulo,
                                    '',
                                    '',
                                    $modulo['r'] ?? false,
                                    $modulo['w'] ?? false,
                                    $modulo['u'] ?? false,
                                    $modulo['d'] ?? false
                                );
                            }

                            foreach (($modulo['niveles']['data'] ?? []) as $nivel) {

                                $nomNivel = $nivel['nombre'] ?? '';

                                // Sección
                                if ($algTrue(
                                    $nivel['r'] ?? false,
                                    $nivel['w'] ?? false,
                                    $nivel['u'] ?? false,
                                    $nivel['d'] ?? false
                                )) {
                                    $infoDetalle[] = $fila(
                                        $nomModulo,
                                        $nomNivel,
                                        '',
                                        $nivel['r'] ?? false,
                                        $nivel['w'] ?? false,
                                        $nivel['u'] ?? false,
                                        $nivel['d'] ?? false
                                    );
                                }

                                // Opciones
                                foreach (($nivel['opciones']['data'] ?? []) as $op) {
                                    if ($algTrue(
                                        $op['r'] ?? false,
                                        $op['w'] ?? false,
                                        $op['u'] ?? false,
                                        $op['d'] ?? false
                                    )) {
                                        $infoDetalle[] = $fila(
                                            $nomModulo,
                                            $nomNivel,
                                            $op['nom_opcion'] ?? $op['nombre'] ?? '',
                                            $op['r'] ?? false,
                                            $op['w'] ?? false,
                                            $op['u'] ?? false,
                                            $op['d'] ?? false
                                        );
                                    }
                                }

                                // Secciones
                                foreach (($nivel['secciones']['data'] ?? []) as $seccion) {

                                    $nomCabecera = $nomNivel . ' / ' . ($seccion['nombre'] ?? '');

                                    // Fila de la sección
                                    if ($algTrue(
                                        $seccion['r'] ?? false,
                                        $seccion['w'] ?? false,
                                        $seccion['u'] ?? false,
                                        $seccion['d'] ?? false
                                    )) {
                                        $infoDetalle[] = $fila(
                                            $nomModulo,
                                            $nomCabecera,
                                            '',
                                            $seccion['r'] ?? false,
                                            $seccion['w'] ?? false,
                                            $seccion['u'] ?? false,
                                            $seccion['d'] ?? false
                                        );
                                    }

                                    foreach (($seccion['opciones']['data'] ?? []) as $op) {
                                        if ($algTrue(
                                            $op['r'] ?? false,
                                            $op['w'] ?? false,
                                            $op['u'] ?? false,
                                            $op['d'] ?? false
                                        )) {
                                            $infoDetalle[] = $fila(
                                                $nomModulo,
                                                $nomCabecera,
                                                $op['nom_opcion'] ?? $op['nombre'] ?? '',
                                                $op['r'] ?? false,
                                                $op['w'] ?? false,
                                                $op['u'] ?? false,
                                                $op['d'] ?? false
                                            );
                                        }
                                    }
                                }
                            }
                        }

                        $info = [
                            "cabecera" => $cabecera,
                            "detalle"  => [
                                "columnas"  => ["Modulo", "Sección", "Opción", "Leer", "Crear", "Actualizar", "Eliminar"],
                                "contenido" => $infoDetalle,
                            ],
                        ];
                        ////////////////////////
                        if ($opcion == 1) {
                            $arrResponse = array("status" => true, "msg" => 'Datos guardados.',"id" => $request);
                            $tipoAuditoria = "crear";
                        } else {
                            $arrResponse = array("status" => true, "msg" => 'Datos actualizados.');
                            $tipoAuditoria = "editar";
                        }

                        HelperVarios::auditoria($intConsecutivo, $tipoAuditoria, "Permisos por perfil", $info);

                    } elseif ($request == "existe") {
                        $arrResponse = array("status" => false, "msg" => 'El nombre ya existe, intente con otro.');
                    } else {
                        $arrResponse = array("status" => false, "msg" => 'Ha ocurriendo un error, inténtelo de nuevo.');
                    }
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getBuscar()
    {
        if (checkPermiso("r")) {
            $intPaginas = intval($_POST['paginas']);
            $intPaginaNow = intval($_POST['pagina']);
            $intCodigo = strClean($_POST['codigo']);
            $strBuscar = strClean($_POST['buscar']);
            $request = $this->model->selectBuscar($intPaginas, $intPaginaNow, $intCodigo, $strBuscar);
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDatos()
    {
        if (checkPermiso("r")) {
            if ($_POST) {
                $intId = intval($_POST['codigo']);
                $request = $this->model->selectDatos($intId);
                if (empty($request)) {
                    $arrResponse = array("status" => false,"consecutivo" => searchConsec("roles ", "id_rol") - 1);
                } else {
                    $arrResponse = array(
                        "status" => true,
                        "data" => $request,
                        "consecutivos" => getConsecutivos("roles", "id_rol"),
                        "permisos" => $this->getGeneralPermisos($intId)
                    );
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function delDatos()
    {
        if (checkPermiso("d")) {
            if ($_POST) {
                $intId = intval($_POST['codigo']);
                $request = $this->model->selectDatos($intId);
                if (empty($request)) {
                    $arrResponse = array("status" => false,"msg" => "No se ha encontrado ninguna información.");
                } else {
                    $request = $this->model->deleteDatos($intId);
                    if (!($request > 0 || $request == "ok")) {
                        $arrResponse = array("status" => false,"msg" => "No se ha podido eliminar, intente de nuevo");
                    } else {
                        $arrResponse = array("status" => true,"msg" => "Datos eliminados");
                    }
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getPermisos()
    {
        if (checkPermiso("r")) {
            if ($_POST) {
                $intConsecutivo = intval($_POST['codigo']);
                echo json_encode($this->getGeneralPermisos($intConsecutivo), JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getGeneralPermisos($intConsecutivo)
    {
        $request = $this->model->selectPermisos($intConsecutivo);
        $arrResponse = [
            "data" => $request,
            "r" => array_all($request, fn ($e) => $e['r']),
            "w" => array_all($request, fn ($e) => $e['w']),
            "u" => array_all($request, fn ($e) => $e['u']),
            "d" => array_all($request, fn ($e) => $e['d']),
        ];
        return $arrResponse;
    }
}
