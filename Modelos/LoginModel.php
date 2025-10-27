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
            $sql="SELECT us.nom_usu as usuario,us.est_usu as estado,us.id_usu as id,pass_usu
            FROM usuarios us
            INNER JOIN roles ro ON us.id_rol = ro.id_rol
            WHERE us.usu_usu='$this->strUsuario' AND us.pass_usu='$this->strContrasena' AND us.est_usu='1'";
            $request = $this->select($sql);

            if(!empty($request)){
                if(!$this->isSha256($request['pass_usu'])){
                    $sql = "UPDATE usuarios SET pass_usu = ? WHERE id_usu = {$request['id']}";
                    $this->update($sql,[hash("SHA256",$this->strContrasena)]);
                }
            }else{
                $this->strContrasena = hash("SHA256",$this->strContrasena);
                $sql="SELECT us.nom_usu as usuario,us.est_usu as estado,us.id_usu as id,pass_usu
                FROM usuarios us
                INNER JOIN roles ro ON us.id_rol = ro.id_rol
                WHERE us.usu_usu='$this->strUsuario' AND us.pass_usu='$this->strContrasena' AND us.est_usu='1'";
                $request = $this->select($sql);
            }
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
            getPermisos();
        }

        public function updateSuperAdmin(){
            $sql = "UPDATE usuarios SET id_usu = ? WHERE id_usu = 3";
            $request = $this->update($sql,[1]);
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
            WHERE modulo_rol.id_rol = $this->intIdRol AND modulos.id_modulo != 3
            GROUP BY modulos.nombre,modulos.id_modulo,modulos.libre 
            ORDER BY modulos.id_modulo";
            $request = $this->select_all($sql);
            foreach ($request as &$data) {
                $data['ruta'] = str_replace(".php","",$data['ruta']);
                $data['ruta'] = URL."/".$data['ruta'];
                if($data['id'] == 1){
                    $data['img'] = media()."/img/modulo_contabilidad.png";
                    $data['descripcion'] = "Lleve el control detallado de los ingresos y gastos de la entidad con reportes claros que garantizan transparencia y eficiencia en la gestión financiera.";
                }else if($data['id'] == 8){
                    $data['img'] = media()."/img/modulo_contratacion.png";
                    $data['descripcion'] = "Administre de manera organizada y ágil todos los procesos de contratación, asegurando cumplimiento normativo y trazabilidad.";
                }if($data['id'] == 2){
                    $data['img'] = media()."/img/modulo_gestion_humana.png";
                    $data['descripcion'] = "Optimice la administración del personal, desde la vinculación hasta la gestión del talento.";
                }if($data['id'] == 9){
                    $data['img'] = media()."/img/modulo_planeacion.png";
                    $data['descripcion'] = "Diseñe, ejecute y dé seguimiento a los planes estratégicos institucionales, alineando los recursos con los objetivos de la entidad.";
                }if($data['id'] == 11){
                    $data['img'] = media()."/img/modulo_presupuesto.png";
                    $data['descripcion'] = "Planifique y controle la ejecución de los recursos financieros de manera eficiente, asegurando la correcta asignación a las operaciones de la entidad.";
                }if($data['id'] == 7){
                    $data['img'] = media()."/img/modulo_mipg.png";
                    $data['descripcion'] = "Implemente el Modelo Integrado de Planeación y Gestión con herramientas que facilitan el seguimiento, control y mejora continua de la gestión pública.";
                }if($data['id'] == 4){
                    $data['img'] = media()."/img/modulo_tesoreria.png";
                    $data['descripcion'] = "Gestione con seguridad y precisión el flujo de caja y los movimientos bancarios, garantizando liquidez y control financiero.";
                }if($data['id'] == 6){
                    $data['img'] = media()."/img/modulo_activos.png";
                    $data['descripcion'] = "Supervise y administre el ciclo de vida de los activos físicos de la entidad, asegurando su uso eficiente y prolongando su vida útil.";
                }if($data['id'] == 5){
                    $data['img'] = media()."/img/modulo_almacen.png";
                    $data['descripcion'] = "Controle entradas, salidas e inventario con exactitud, asegurando disponibilidad de bienes y una logística eficiente.";
                }if($data['id'] == 13){
                    $data['img'] = media()."/img/modulo_parametrizacion.png";
                    $data['descripcion'] = "Configure el sistema según las necesidades de la entidad, asegurando un inicio ágil y adaptado a cada proceso institucional.";
                }if($data['id'] == 0){
                    $data['img'] = media()."/img/modulo_administracion.png";
                    $data['descripcion'] = "Centralice la gestión general de la entidad, con acceso a la creación de usuarios y gestión de permisos.";
                }if($data['id'] == 12){
                    $data['img'] = media()."/img/modulo_informes.png";
                    $data['descripcion'] = "Acceda a reportes, indicadores y archivos actualizados que respaldan la transparencia y la rendición de cuentas.";
                }if($data['id'] == 10){
                    $data['img'] = media()."/img/modulo_servicios.png";
                    $data['descripcion'] = "Gestione de forma organizada los servicios públicos de la entidad, garantizando continuidad y optimización de los recursos.";
                }if($data['id'] == 14){
                    $data['img'] = media()."/img/modulo_transporte.png";
                    $data['descripcion'] = "Administre eficazmente los servicios de transporte y movilidad institucional, priorizando la eficiencia y el servicio a la comunidad.";
                }
            }
            $_SESSION['modulos'] = $request;
        }

        private function isSha256($cadena) {
            return preg_match('/^[a-f0-9]{64}$/i', $cadena) === 1;
        }
    }
?>
