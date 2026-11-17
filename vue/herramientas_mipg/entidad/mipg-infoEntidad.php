<?php

require __DIR__ . '/../../../vendor/autoload.php';

use AMS\Payroll;

	require_once '../../../comun.inc';
	require '../../../funciones.inc';
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	if($_POST){
		$base = isset($_POST['base']) ?  base64_decode($_POST['base']) : null;
		$usuario = isset($_POST['usuario']) ? base64_decode($_POST['usuario']) : null;
		$obj = new Plantilla($base, $usuario);
		switch ($_POST['action']){
			case 'iniDepartamento':
				$obj->iniDepartamento();
			break;
			case 'iniMunicipio':
				$obj->iniMunicipio();
			break;
			case 'infoInicial':
				$obj->infoInicial();
			break;
			case 'iniTerceros':
				$obj->iniTerceros();
			break;

            case 'getOperadorPlanillas':
                $obj->getOperadorPlanillas();
                break;

			case 'infoSave':
				$obj->infoSave();
			break;

		}
	}
	class Plantilla{
		private $linkbd;
		public function __construct($base = null, $usuario = null) {
			if (!empty($base) && !empty($usuario)) {
				$this->linkbd = conectar_Multi($base, $usuario);
			} else {
				$this->linkbd = conectar_v7();
			}
			$this->linkbd->set_charset("utf8");
		}
		public function iniDepartamento(){
			if(!empty($_SESSION)){
				echo json_encode($this->selectDepartamento(),JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectDepartamento(){
			$sql = "SELECT danedpto, nombredpto FROM danedpto ORDER BY nombredpto ASC";
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			return $request;
		}
		public function iniMunicipio(){
			if(!empty($_SESSION)){
				echo json_encode($this->selectMunicipio(),JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectMunicipio(){
			$dpto = $_POST['selectDpto'];
			$sql = "SELECT danemnpio, nom_mnpio FROM danemnpio WHERE danedpto = '$dpto' ORDER BY nom_mnpio ASC";
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			return $request;
		}
		public function infoInicial(){
			if(!empty($_SESSION)){
				$arrResponse = [
					"inicial"=>$this->selectInicial(),
					"modulos"=>$this->selectModulos()
				];
				echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectModulos(){
			$sql = "SELECT m.id_modulo as id,
			m.nombre,
			conf.correo
			FROM modulos m
			LEFT JOIN configbasica_modulos conf ON conf.modulo_id = m.id_modulo
			WHERE m.estado = 1 ORDER BY m.nombre"; 
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			return $request;
		}
		public function selectInicial(){
			$sql = "SELECT * FROM configbasica";
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
			return $request;
		}
		public function iniTerceros(){
			if(!empty($_SESSION)){
				$arrData = [
					"terceros" =>$this->selectTerceros()
				];
				echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectTerceros(){
			$sql = "SELECT CONCAT(razonsocial,' ',nombre1,' ',nombre2,' ',apellido1,' ',apellido2) as nombre, cedulanit as documento
			FROM terceros WHERE estado = 'S'";
			$request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
			return $request;
		}
		public function infoSave(){
            $this->updateOperadorPlanilla();

			$inf_Nit = $_POST['varNit'];
			$inf_Razon = $_POST['varRazonsocial'];
			$inf_Direc = $_POST['varDireccion'];
			$inf_Telef = $_POST['varTelefono'];
			$inf_Web = $_POST['varWeb'];
			$inf_Email = $_POST['varEmail'];
			$inf_Reprenom = $_POST['varRepresentante'];
			$inf_Codcontra = $_POST['varCodcontaduria'];
			$inf_Igac = $_POST['varIgac'];
			$inf_Sigla = $_POST['varSigla'];
			$inf_Liquida = $_POST['varLiquidacion'];
			$inf_Orden = $_POST['varOrden'];
			$inf_Version = $_POST['varVersion'];
			$inf_Redondeo = $_POST['varRedondeo'];
			$inf_Restriccion = $_POST['varRestriccion'];
			$inf_Area = $_POST['varArea'];
			$inf_Repredoc = $_POST['varCedulareplegal'];
			$inf_Depto = $_POST['varDepto'];
			$inf_Mpio = $_POST['varMpio'];
			$inf_Tipo = $_POST['varTipo'];
			$inf_Arldoc = $_POST['varArldoc'];
			$inf_Arlnom = $_POST['varArlnombre'];
			$inf_Icbfdoc = $_POST['varIcbfdoc'];
			$inf_Icbfnom = $_POST['varIcbfnombre'];
			$inf_Senadoc = $_POST['varSenadoc'];
			$inf_Senanom = $_POST['varSenanombre'];
			$inf_Instecdoc = $_POST['varInstecdoc'];
			$inf_Instecnom = $_POST['varInstecnombre'];
			$inf_Ccfdoc = $_POST['varCcfdoc'];
			$inf_Ccfnom = $_POST['varCcfnombre'];
			$inf_Esapdoc = $_POST['varEsapdoc'];
			$inf_Esapnom = $_POST['varEsapnombre'];
			$arr_modulos = json_decode($_POST['modulos'],true);
			$sql = "DELETE FROM configbasica";
			if (mysqli_query($this->linkbd, $sql)) {
				$sql = "INSERT INTO configbasica (nit, razonsocial, direccion, telefono, web, email, representante, estado, codcontaduria, igac, sigla, liquidacion, orden, cedulareplegal, depto, mnpio, tipo_entidad, arl_doc, arl_nombre, icbf_doc, icbf_nombre, sena_doc, sena_nombre, istec_doc, istec_nombre, cajac_doc, cajac_nombre, esap_cod, esap_nombre,version, area, redondeo_miles, restriccion_fechas) VALUES ('$inf_Nit', '$inf_Razon', '$inf_Direc', '$inf_Telef', '$inf_Web', '$inf_Email', '$inf_Reprenom', 'S', '$inf_Codcontra', '$inf_Igac', '$inf_Sigla', '$inf_Liquida', '$inf_Orden', '$inf_Repredoc', '$inf_Depto', '$inf_Mpio', '$inf_Tipo', '$inf_Arldoc', '$inf_Arlnom', '$inf_Icbfdoc', '$inf_Icbfnom', '$inf_Senadoc', '$inf_Senanom', '$inf_Instecdoc', '$inf_Instecnom', '$inf_Ccfdoc', '$inf_Ccfnom', '$inf_Esapdoc', '$inf_Esapnom', '".$inf_Version."', '".$inf_Area."', '$inf_Redondeo', '$inf_Restriccion')";
				if (mysqli_query($this->linkbd, $sql)) {
					mysqli_query($this->linkbd, "TRUNCATE configbasica_modulos");
					foreach ($arr_modulos as $mod) {
						$sql = "INSERT INTO configbasica_modulos(modulo_id,correo) VALUES($mod[id],'$mod[correo]')";
						mysqli_query($this->linkbd, $sql);
					}
					echo json_encode(['status' => 'success']);
				} else {
					echo json_encode(['status' => 'error', 'message' => 'Error al insertar los datos.']);
				}
			} else {
				echo json_encode(['status' => 'error', 'message' => 'Error al eliminar los datos anteriores.']);
			}
			die();
		}

        /**
         * TODO: Implementar endpoint para leer los operadores disponibles en el sistema
         */
        public function getOperadorPlanillas()
        {
            if (empty($_SESSION)) {
                die;
            }

            echo json_encode(['operadorPlanillas' => [
                'SOI', 'Asopagos', 'Aportes En Linea'
            ]], JSON_UNESCAPED_UNICODE);

            die;
		}

        public function updateOperadorPlanilla()
        {
            if (empty($operadorPlanilla = $_POST['operadorPlanilla'])) {
                return;
            }

            try {
                new Payroll()->updatePayrollOperatorSetting($operadorPlanilla);
            } catch (\AMS\ApiException) {
                echo json_encode(['status' => 'error', 'message' => 'Error al actualizar el operador de planillas']);
                die;
            }
        }
	}
