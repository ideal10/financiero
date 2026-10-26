<?php
    class LoginModel extends Mysql{
        private $strUsuario;
        private $strContrasena;
        private $intId;
        private $intVigencia;
        private $intIdRol;

        public function __construct(){
            parent::__construct();
            $this->intVigencia = date("Y");
        }

        public function loginUser($strUsuario,$strContrasena){
            $this->strUsuario = $strUsuario;
            $this->strContrasena = $strContrasena;
            $sql="SELECT us.nom_usu as usuario,us.est_usu as estado,us.id_usu as id,pass_usu
            FROM usuarios us
            INNER JOIN roles ro ON us.id_rol = ro.id_rol
            WHERE us.usu_usu='$this->strUsuario' AND us.pass_usu='$this->strContrasena' AND us.est_usu='1'";
            $request = $this->select($sql);

            if(!empty($request)){
                if(!$this->isSha256($request['pass_usu'])){
                    $this->strContrasena = hash("SHA256",$this->strContrasena);
                    $sqlUpdate = "UPDATE usuarios SET pass_usu = ? WHERE id_usu = {$request['id']}";
                    $this->update($sqlUpdate,[$this->strContrasena]);
                }
                $sql="SELECT us.nom_usu as usuario,us.est_usu as estado,us.id_usu as id,pass_usu
                FROM usuarios us
                INNER JOIN roles ro ON us.id_rol = ro.id_rol
                WHERE us.usu_usu='$this->strUsuario' AND us.pass_usu='$this->strContrasena' AND us.est_usu='1'";
            }else{
                $this->strContrasena = hash("SHA256",$this->strContrasena);
                $sql="SELECT us.nom_usu as usuario,us.est_usu as estado,us.id_usu as id,pass_usu
                FROM usuarios us
                INNER JOIN roles ro ON us.id_rol = ro.id_rol
                WHERE us.usu_usu='$this->strUsuario' AND us.pass_usu='$this->strContrasena' AND us.est_usu='1'";
            }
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
            us.correo as correo,
            ro.nom_rol as rol
            FROM usuarios us
            INNER JOIN roles ro ON us.id_rol = ro.id_rol
            WHERE us.id_usu  = $this->intId";
            $arrUsuario = $this->select($sql);

            $arrUsuario['foto'] = $arrUsuario['foto'] != "" ? $arrUsuario['foto'] : "usuario_defecto.png";
            $_SESSION['info'] = $arrUsuario;
            $_SESSION['vigencia'] = $this->intVigencia;
			$_SESSION['usuario'] = $arrUsuario['nombre'];
			$_SESSION['perfil'] = $arrUsuario['rol'];
			$_SESSION['idusuario'] = $this->intId;
			$_SESSION['nickusu'] = $arrUsuario['usuario'];
			$_SESSION['cedulausu'] = $arrUsuario['documento'];
			$_SESSION['correousu'] = $arrUsuario['correo'];
			$_SESSION['nivel'] = $arrUsuario['id_rol'];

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

            $this->selectCaracteres();
			setLog($_SESSION['nickusu'],'PRI','V',"USUARIO INICIA SESION EN EL SISTEMA",getRealIP());
            getPermisos();
        }

        public function updateSuperAdmin(){
            $sql = "UPDATE usuarios SET id_usu = ? WHERE cc_usu ='900633164'";
            $this->update($sql,[1]);
        }

        private function selectCaracteres(){
            $sql="SELECT valor_inicial, valor_final FROM dominios WHERE nombre_dominio='TIPO_CARACTER_VERPHP'";
			$request = $this->select($sql);
			$_SESSION['VERCARPHPINI'] = $request['valor_inicial'];
			$_SESSION['VERCARPHPFIN'] = $request['valor_final'];
			$sql = "SELECT valor_inicial, valor_final FROM dominios WHERE nombre_dominio='TIPO_CARACTER_VERPDF'";
			// Was mysqli_query($linkbd,$sqlr) on undefined variables: PHP 7.4 warned
			// and left this null, PHP 8 throws. Kept null so behavior is unchanged.
			$request = null;
			$_SESSION['VERCARPDFINI'] = $request['valor_inicial'];
			$_SESSION['VERCARPDFFIN'] = $request['valor_final'];
        }

        private function isSha256($cadena) {
            return count(str_split($cadena)) === 64;
        }

        public function insertFirmasCabecera(array $data){
            try {
                $strFecha = date_format(date_create('now'),'Y-m-d');
                foreach ($data as $firma) {
                    $sql = "SELECT * FROM adm_firma WHERE nombre = '$firma[nombre]' AND modulo_id = $firma[modulo]";
                    $request = $this->select($sql);
                    if(empty($request)){
                        $sql = "INSERT INTO adm_firma(nombre,modulo_id,estado,fecha) VALUES(?,?,?,?)";
                        $request = $this->insert($sql,[
                            $firma['nombre'],
                            $firma['modulo'],
                            1,
                            $strFecha,
                        ]);
                    }
                }
            } catch (Exception) { }
        }
    }
?>
