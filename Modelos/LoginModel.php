<?php
    class LoginModel extends Mysql{
        private $strUsuario;
        private $strContrasena;
        private $intId;
        private $intVigencia;
        private $intIdRol;

        function __construct(){
            parent::__construct();
            $this->intVigencia = date("Y");
        }

        public function loginUser($strUsuario,$strContrasena){
            $this->strUsuario = $strUsuario;
            $this->strContrasena = $strContrasena;
            $sql="SELECT us.nom_usu as usuario,us.est_usu as estado,us.id_usu as id
            FROM usuarios us
            INNER JOIN roles ro ON us.id_rol = ro.id_rol
            WHERE us.usu_usu='$this->strUsuario' AND us.pass_usu='$this->strContrasena' AND us.est_usu='1'";
            $request = $this->select($sql);
            return $request;
        }
        public function sessionLogin(int $id){
            $this->intId = $id;
            $sql = "SELECT us.nom_usu as nombre,
            us.est_usu as estado,
            us.id_usu as id,
            us.id_rol,
            us.cc_usu as documento,
            us.usu_usu as usuario,
            us.foto_usu as foto,
            ro.nom_rol as rol
            FROM usuarios us
            INNER JOIN roles ro ON us.id_rol = ro.id_rol
            WHERE us.id_usu  = $this->intId";
            $arrUsuario = $this->select($sql);
            $_SESSION['info'] = $arrUsuario;
            $_SESSION['vigencia'] = $this->intVigencia;
			$_SESSION['usuario'] = $arrUsuario['nombre'];
			$_SESSION['perfil'] = $arrUsuario['rol'];
			$_SESSION['idusuario'] = $this->intId;
			$_SESSION['nickusu'] = $arrUsuario['usuario'];
			$_SESSION['cedulausu'] = $arrUsuario['documento'];
			$_SESSION['nivel'] = $arrUsuario['id_rol'];
			$_SESSION['linkmod'] = array();
			if($arrUsuario['foto'] == ""){
				$_SESSION['fotousuario'] = BASE_URL."/imagenes/usuario_on.png";
			}else{
				$_SESSION["fotousuario"] = BASE_URL."/informacion/fotos_usuarios/$dirfoto";
			}
            $_SESSION['prcrear'] = 1;
			$_SESSION['preditar'] = 1;
			$_SESSION['prdesactivar'] = 1;
			$_SESSION['preliminar'] = 1;

            $sql = "SELECT valor_inicial, valor_final, descripcion_valor FROM dominios WHERE nombre_dominio='SEPARADOR_NUMERICO'";
			$arrSeparadores = $this->select($sql);
			if($arrSeparadores['valor_inicial']!=''){
				$_SESSION['spdecimal'] = $arrSeparadores['valor_inicial'];
			}else{
				$_SESSION['spdecimal']= '.';
			}
			if($arrSeparadores['valor_final']!=''){
				$_SESSION['spmillares'] = $arrSeparadores['valor_final'];
			}else{
				$_SESSION['spmillares'] = ',';
			}
			if($arrSeparadores['descripcion_valor']!=''){
				$_SESSION['ndecimales'] = $arrSeparadores['descripcion_valor'];
			}
			else{
				$_SESSION['ndecimales'] = 2;
			}
            $this->selectModulos();
            $this->selectCaracteres();
			setLog($_SESSION['nickusu'],'PRI','V',"USUARIO INICIA SESION EN EL SISTEMA",getRealIP());
        }
        private function selectCaracteres(){
            $sql="SELECT valor_inicial, valor_final FROM dominios WHERE nombre_dominio='TIPO_CARACTER_VERPHP'";
			$request = $this->select($sql);
			$_SESSION['VERCARPHPINI'] = $request['valor_inicial'];
			$_SESSION['VERCARPHPFIN'] = $request['valor_final'];
			$sql = "SELECT valor_inicial, valor_final FROM dominios WHERE nombre_dominio='TIPO_CARACTER_VERPDF'";
			$request = mysqli_fetch_row(mysqli_query($linkbd,$sqlr));
			$_SESSION['VERCARPDFINI'] = $request['valor_inicial'];
			$_SESSION['VERCARPDFFIN'] = $request['valor_final'];
        }
        private function selectModulos(){
            $this->intIdRol = $_SESSION['info']['id_rol'];
            $sql = "SELECT DISTINCT modulos.nombre,
            modulos.id_modulo as id,
            modulos.libre as ruta
            FROM modulos
            INNER JOIN modulo_rol ON modulos.id_modulo = modulo_rol.id_modulo 
            WHERE modulo_rol.id_rol = $this->intIdRol 
            GROUP BY modulos.nombre,modulos.id_modulo,modulos.libre 
            ORDER BY modulos.id_modulo";
            $request = $this->select_all($sql);
            foreach ($request as $data) {
                $_SESSION['linkmod'][$data['id']] =$data['ruta'];
            }
        }
    }
?>
