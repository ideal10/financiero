<?php
namespace App\Http\Controllers\Administracion\Sistema;

use App\Http\Controllers\Controller;
use HelperVarios;

    class UsuariosController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:administracion/sistema/usuarios/buscar');
            if(!isset($_SESSION['login'])){
				header('Location: '.URL);
				die();
			}
        }

        public function crear(){
            if(checkPermiso("w")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>checkPermiso("w"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/usuarios/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/usuarios/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/usuarios/buscar"],
                ];
                $data['titulo_pagina'] = "usuarios";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "Administracion/Sistema/usuarios.js";
                $this->view->getView($this,"Administracion/Sistema/Usuarios/usuarios-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver(string $id = ''){
            if(checkPermiso("r")){
                $intId = intval($id);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/administracion/sistema/usuarios/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/usuarios/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/usuarios/ver/$intId"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/usuarios/buscar"],
                ];
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "usuarios";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['js'] = "Administracion/Sistema/usuarios.js";
                $this->view->getView($this,"Administracion/Sistema/Usuarios/usuarios-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/administracion/sistema/usuarios/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/usuarios/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/inicio"],
                ];
                $data['titulo_pagina'] = "usuarios";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = 1;
                $data['js'] = "Administracion/Sistema/usuarios.js";
                $this->view->getView($this,"Administracion/Sistema/Usuarios/usuarios-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function perfil(){
            $data['botones'] = [
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/administracion/sistema/usuarios/perfil"],
                "atras" => ["mostrar"=>true,"url"=>URL."/principal/inicio"],
            ];
            $data['menu'] = true;
            $data['titulo_pagina'] = "Mi perfil";
            $data['tipo_pagina'] = 2;
            $data['vue'] = 1;
            $data['js'] = "Administracion/Sistema/perfil.js";
            $this->view->getView($this,"Administracion/Sistema/Usuarios/usuarios-perfil",$data,true);
        }

        public function getPerfil(){
            $request = $this->model->selectDatos($_SESSION['id']);
            echo json_encode($request);
        }

        public function updatePerfil(){
            if($_POST){
                $intConsecutivo = $_SESSION['id'];
                $request = $this->model->selectDatos($intConsecutivo);
                if(!empty($request)){
                    $strContrasena = strClean($_POST['contrasena']);
                    $arrValidaciones = [
                        "nombre"=>"required",
                        "usuario"=>"required",
                        "documento"=>"required;CC/NIT",
                        "correo"=>"required|email",
                    ];
                    
                    if($strContrasena != ""){
                        $arrValidaciones["contrasena"] = "min:8";
                    }
                    
                    $errores = validator()->validate($arrValidaciones)->getErrors();
    
                    if(empty($errores)){
                        $strNombre = strClean(ucfirst(strtolower($_POST['nombre'])));
                        $strUsuario = strClean(strtoupper($_POST['usuario']));
                        $strDocumento = strClean($_POST['documento']);
                        $strCorreo = strClean($_POST['correo']);
                        $intPerfil = intval($_POST['perfil']);
                        $intEstado = intval($_POST['estado']);
                        $arrPermisos = json_decode($_POST['permisos'],true);
                        $strContrasena =  $strContrasena != "" ? hash("SHA256",$strContrasena) :"";
                        
                        $strImagen =  "";
                        $arrImagen = [];
                        $opcion = "";
    
                        if(isset($_FILES['imagen'])){
                            $strImagen = "perfil_".bin2hex(random_bytes(6)).'.png';
                            $arrImagen = $_FILES['imagen'];
                        }else{
                            $strImagen = $request['img'];
                        }
    
                        $request = $this->model->updateDatosPerfil($intConsecutivo,$strNombre,$strUsuario,$strDocumento,$strCorreo,$strImagen,$strContrasena);
    
                        if($request !== "existe" && $request > 0){
                            if(!empty($arrImagen)){uploadFile($arrImagen,$strImagen,"/assets/img/");}
                            $arrResponse = array("status" => true, "msg" => 'Datos actualizados.');
                        }else if($request == "existe"){
                            $arrResponse = array("status" => false, "msg" => 'El correo o documento ya existe, intente con otro.');
                        }else{
                            $arrResponse = array("status" => false, "msg" => 'Ha ocurriendo un error, inténtelo de nuevo.');
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores);
                    }
                }else{
                        $arrResponse = array("status"=>false,"msg"=>"El usuario no existe.","errores"=>$errores);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }


        public function guardar(){
            if(checkPermiso("w")){
                $data = json_decode(file_get_contents("php://input"),true);
                if(!empty($data)){
                    $intConsecutivo = intval($data['consecutivo']);
                    $arrValidaciones = [
                        "nombre"=>"required",
                        "usuario"=>"required",
                        "documento"=>"required;CC/NIT",
                        "correo"=>"required|email",
                        "perfil"=>"required|numeric",
                        "estado"=>"required",
                    ];
                    
                    if($intConsecutivo == 0){
                        $arrValidaciones["contrasena"] = "required|min:8";
                    }
                    
                    $errores = validator()->validate($arrValidaciones,$data)->getErrors();

                    if(empty($errores)){
                        $strNombre = strClean(ucfirst(strtolower($data['nombre'])));
                        $strUsuario = strClean(strtoupper($data['usuario']));
                        $strDocumento = strClean($data['documento']);
                        $strCorreo = strClean($data['correo']);
                        $intPerfil = intval($data['perfil']);
                        $intEstado = intval($data['estado']);
                        $arrPermisos = $data['permisos'];

                        $strContrasena =  $data['contrasena'] != "" ? hash("SHA256",strClean($data['contrasena'])) :"";
                        
                        $strImagen =  "";
                        $arrImagen = [];
                        $opcion = "";

                        if(isset($_FILES['imagen'])){
                            $strImagen = "perfil_".bin2hex(random_bytes(6)).'.png';
                            $arrImagen = $_FILES['imagen'];
                        }

                        if($intConsecutivo==0){
                            $opcion = 1;
                            $request = $this->model->insertDatos($strNombre,$strUsuario,$strDocumento,$strCorreo,$intPerfil,$strImagen,$strContrasena,$intEstado);
                            $intConsecutivo = $request;
                        }else{
                            if(checkPermiso("u")){
                                $opcion = 2;

                                if($strImagen == ""){
                                    $request = $this->model->selectDatos($intConsecutivo);
                                    $strImagen = $request['img'];
                                }

                                $request = $this->model->updateDatos($intConsecutivo,$strNombre,$strUsuario,$strDocumento,$strCorreo,$intPerfil,$strImagen,$strContrasena,$intEstado);
                            }
                        }

                        if($request !== "existe" && $request > 0){
                            if(!empty($arrImagen)){uploadFile($arrImagen,$strImagen,"/assets/img/");}
                            $this->model->insertPermisos($intConsecutivo,$intPerfil,$arrPermisos['data']);

                            // Modulo de auditoria
                            
                            $strEstado = ($intEstado == 1) ? 'Activo' : 'Inactivo';

                            $cabecera = [
                                "Nombre|$strNombre",
                                "Usuario|$strUsuario",
                                "Documento|$strDocumento",
                                "Correo|$strCorreo  ",
                                "Perfil|$intPerfil",
                                "Estado|$strEstado",
                            ];

                            $infoDetalle = [];

                            $bool = function ($v) {
                                return ($v === true || $v === 1 || $v === '1' || $v === 'true') ? 'SI' : 'NO';
                            };

                            $algTrue = function ($r, $w, $u, $d) {
                                foreach ([$r, $w, $u, $d] as $v) {
                                    if ($v === true || $v === 1 || $v === '1' || $v === 'true') return true;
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
                                if ($algTrue($modulo['r'] ?? false, $modulo['w'] ?? false,
                                            $modulo['u'] ?? false, $modulo['d'] ?? false)) {
                                    $infoDetalle[] = $fila(
                                        $nomModulo, '', '',
                                        $modulo['r'] ?? false,
                                        $modulo['w'] ?? false,
                                        $modulo['u'] ?? false,
                                        $modulo['d'] ?? false
                                    );
                                }

                                foreach (($modulo['niveles']['data'] ?? []) as $nivel) {

                                    $nomNivel = $nivel['nombre'] ?? '';

                                    // Sección
                                    if ($algTrue($nivel['r'] ?? false, $nivel['w'] ?? false,
                                                $nivel['u'] ?? false, $nivel['d'] ?? false)) {
                                        $infoDetalle[] = $fila(
                                            $nomModulo, $nomNivel, '',
                                            $nivel['r'] ?? false,
                                            $nivel['w'] ?? false,
                                            $nivel['u'] ?? false,
                                            $nivel['d'] ?? false
                                        );
                                    }

                                    // Opciones
                                    foreach (($nivel['opciones']['data'] ?? []) as $op) {
                                        if ($algTrue($op['r'] ?? false, $op['w'] ?? false,
                                                    $op['u'] ?? false, $op['d'] ?? false)) {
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
                                        if ($algTrue($seccion['r'] ?? false, $seccion['w'] ?? false,
                                                    $seccion['u'] ?? false, $seccion['d'] ?? false)) {
                                            $infoDetalle[] = $fila(
                                                $nomModulo, $nomCabecera, '',
                                                $seccion['r'] ?? false,
                                                $seccion['w'] ?? false,
                                                $seccion['u'] ?? false,
                                                $seccion['d'] ?? false
                                            );
                                        }

                                        foreach (($seccion['opciones']['data'] ?? []) as $op) {
                                            if ($algTrue($op['r'] ?? false, $op['w'] ?? false,
                                                        $op['u'] ?? false, $op['d'] ?? false)) {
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

                        
                            if($opcion == 1){
                                $arrResponse = array("status" => true, "msg" => 'Datos guardados.',"id"=>$request);
                                $tipoAuditoria = "crear";
                            }else{
                                $arrResponse = array("status" => true, "msg" => 'Datos actualizados.');
                                $tipoAuditoria = "editar";
                            }

                            HelperVarios::auditoria($strDocumento, $tipoAuditoria,"Permisos por usuario",$info);
                            
                        }else if($request == "existe"){
                            $arrResponse = array("status" => false, "msg" => 'El correo o documento ya existe, intente con otro.');
                        }else{
                            $arrResponse = array("status" => false, "msg" => 'Ha ocurriendo un error, inténtelo de nuevo.');
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $strBuscar = strClean($_POST['buscar']);
                $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strBuscar);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDatos(){
            if(checkPermiso("r")){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = [];

                    if($intId != 1 || $_SESSION['id'] == 1){
                        $request = $this->model->selectDatos($intId);
                    }
                    
                    if(!empty($request)){
                        $arrResponse = array(
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos("usuarios","id_usu"),
                            "permisos"=>$this->getGeneralPermisos($intId,$request['id_rol']),
                            "perfiles"=>$this->model->selectPerfiles()
                        );
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("usuarios ","id_usu")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatosIniciales(){
            if(checkPermiso("r")){
                if($_POST){
                    $intConsecutivo = intval($_POST['codigo']);
                    $arrResponse = [
                        "permisos"=> $this->getGeneralPermisos("",$intConsecutivo),
                        "perfiles"=>$this->model->selectPerfiles()
                    ];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getPermisos(){
            if(checkPermiso("r")){
                if($_POST){
                    $intConsecutivo = intval($_POST['codigo']);
                    echo json_encode($this->getGeneralPermisos("",$intConsecutivo),JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getGeneralPermisos($intConsecutivo="",$intPerfil=""){
            $request = $this->model->selectPermisos($intConsecutivo,$intPerfil);
            $arrPrueba =[false,false,false];
            $arrResponse = [
                "data"=>$request,
                "r"=>array_all($request,fn($e) => $e['r']),
                "w"=>array_all($request,fn($e) => $e['w']),
                "u"=>array_all($request,fn($e) => $e['u']),
                "d"=>array_all($request,fn($e) => $e['d']),
            ];
            return $arrResponse;
        }

        public function delDatos(){
            if(checkPermiso("d")){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){ 
                        $request = $this->model->deleteDatos($intId);
                        if($request > 0 || $request =="ok"){
                            $arrResponse = array("status"=>true,"msg"=>"Datos eliminados");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido eliminar, intente de nuevo");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No se ha encontrado ninguna información.");
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>