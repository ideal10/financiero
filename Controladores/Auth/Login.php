<?php
    class Login extends Controllers{
        public function __construct(){
            session_start();
			session_regenerate_id(true);
            parent::__construct();
            if($_SESSION['login']){
				header('Location: '.URL."/principal/inicio");
				die();
			}
        }
        public function login(){
            runMigrations("migrate");
            $this->updateInfo();
            $configBasica = configBasica();
            $razonsocial = strtoupper(replaceChar(($configBasica['razonsocial'])));

            $data['razon_social'] = $razonsocial;
            $data['js'] = "login.js";
            $data['nav'] = false;
            $data['header'] = false;
            $this->view->getView($this,"login",$data);
        }
        
        public function loginUser(){
            
            if($_POST){
                $errors = validator()->validate([
                    "usuario"=>"required",
                    "contrasena"=>"required"
                ])->getErrors();
                if(empty($errors)){
                    $strUsuario = strClean($_POST['usuario']);
                    $strContrasena = strClean($_POST['contrasena']);
                    $request = $this->model->loginUser($strUsuario, $strContrasena);
                    $estado = configBasica()['estado'];
                    if($estado == "S" || $request['id'] == 1){
                        if(!empty($request)){
                            if($request['estado']){
                                $_SESSION['id'] = $request['id'];
                                $_SESSION['login'] = true;
                                // Stashed transiently so AMS\Auth::issueEmbedToken() can
                                // challenge financiero's /verify-credentials to sync a
                                // not-yet-mirrored PrivateUser on first embed; consumed
                                // and unset there.
                                $_SESSION['ams_pw'] = $strContrasena;
                                $this->model->sessionLogin($request['id']);
                                $arrResponse = array("status" => true, "msg" => 'Sesión iniciada.');
                            }else{
                                $arrResponse = array("status" => false, "msg" => 'El usuario no está activo.');
                            }
                        }else{
                            $arrResponse = array("status" => false, "msg" => 'El usuario o la contraseña son incorrectos.',"errors"=>$errors);
                        }
                    }else{
                        $arrResponse = array(
                            "status" => false, 
                            "msg" => 'La entidad no se encuentra al día con los pagos para el acceso autorizado del sistema. Comuníquese de inmediato con el encargado.'
                        );
                    }
                }else{
                    $arrResponse = array("status" => false, "msg" => 'No es posible iniciar sesión, por favor revise los campos.',"errors"=>$errors);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        private function updateInfo(){
            require_once BASE_URL.'/Librerias/services/Navegacion/Navegacion.php';
            insertFuncionesAuditoria("teso_funciones",["Otros Recaudos"]);
            $this->model->insertFirmasCabecera([
                [
                    "id"=>1,
                    "nombre"=>"Certificado de proyecto",
                    "modulo"=>9
                ],
                [
                    "id"=>2,
                    "nombre"=>"Solicitud de proyecto",
                    "modulo"=>9
                ],
                [
                    "id"=>3,
                    "nombre"=>"Aprobar nomina",
                    "modulo"=>2
                ],
                [
                    "id"=>4,
                    "nombre"=>"Modificación a la programación presupuestal",
                    "modulo"=>11
                ],
            ]);
            $nav = new Navegacion(new Mysql());
            $nav->update();
        }
    }
?>