<?php
    class Login extends Controllers{
        public function __construct(){
            session_start();
			session_regenerate_id(true);
            parent::__construct();

            if(isset($_SESSION['login'])){
				header('Location: '.URL."/inicio");
				die();
			}
        }
        public function login(){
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

                    if(!empty($request)){
                        if($request['estado']){
                            $_SESSION['id'] = $request['id'];
							$_SESSION['login'] = true;
                            $this->model->sessionLogin($request['id']);
                            $arrResponse = array("status" => true, "msg" => 'Sesión iniciada.');
                        }else{
                            $arrResponse = array("status" => false, "msg" => 'El usuario no está activo.');
                        }
                    }else{
                        $arrResponse = array("status" => false, "msg" => 'El usuario o la contraseña son incorrectos.',"errors"=>$errors);
                    }
                }else{
                    $arrResponse = array("status" => false, "msg" => 'No es posible iniciar sesión, por favor revise los campos.',"errors"=>$errors);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function updateInfo(){
            require_once BASE_URL.'/Librerias/services/Navegacion/Navegacion.php';
            updateExcel();
            insertFuncionesAuditoria("srv_funciones",["Reversion Factura"]);
            $this->model->updateSuperAdmin();

            $nav = new Navegacion(new Mysql());
            $nav->setModulos(MODULOS);
            $nav->update(true,true);
        }
    }
?>