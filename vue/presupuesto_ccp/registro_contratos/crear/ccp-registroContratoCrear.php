<?php
	require_once '../../../../comun.inc';
	require '../../../../funciones.inc';
	require '../../../../funcionesSP.inc.php';
	require '../../../../validaciones.inc';
	session_start();
	if($_POST){
		$base = isset($_POST['base']) ?  base64_decode($_POST['base']) : null;
		$usuario = isset($_POST['usuario']) ? base64_decode($_POST['usuario']) : null;
		$obj = new Plantilla($base, $usuario);
		switch ($_POST['action']){
			case 'infoInicial':
				$obj->getData();
			break;
			case 'iniCDP':
				$obj->iniCDP();
			break;
			case 'calConsecutivo':
				$obj->calConsecutivo();
			break;
			case 'iniTerceros':
				$obj->iniTerceros();
			break;
			case 'save':
				$obj->guardar();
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
		public function calConsecutivo(){
			if(!empty($_POST)){
				$codigo = $this->selectConsecutivo();
				$arrData = array(
					"codigo" => $codigo 
				);
				echo json_encode($arrData, JSON_UNESCAPED_UNICODE);
			} else {
				echo json_encode(["error" => "No data received"]);
			}
			die();
		}
		
		public function iniCDP(){
			if(!empty($_SESSION)){
				$arrData = array(
					"cdps" =>$this->selectCDP()
				);
				echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectCDP(){
			$vigencia = $_POST['vigencia'];
			$sql = "SELECT c.consvigencia, c.vigencia, c.objeto, c.valor, sc.id_solicitud_cdp
			FROM ccpetcdp AS c
			INNER JOIN ccpet_solicitud_cdp AS sc
			ON c.consvigencia = sc.consecutivo AND c.vigencia = sc.vigencia
			WHERE c.vigencia = '$vigencia' 
			AND c.tipo_mov = '201'
			AND NOT EXISTS (
				SELECT 1
				FROM ccp_registro_contrato AS rc
				WHERE rc.cdp = c.consvigencia
				AND rc.vigencia = c.vigencia
			)";
	
			$request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
			$total = count($request);
			for ($i = 0; $i < $total; $i++) {
				$sql1 = "SELECT pc.id, pc.codplan, pc.modalidad, pc.duracionest, ps.tipo_contrato
				FROM plan_solicitud_cdp AS ps
				INNER JOIN contraplancompras AS pc
				ON ps.id_paa = pc.id
				WHERE ps.id = '{$request[$i]['id_solicitud_cdp']}'";
				$request1 = mysqli_fetch_all(mysqli_query($this->linkbd,$sql1),MYSQLI_ASSOC);
				$request[$i]['id_planc'] = $request1[0]['id'];
				$request[$i]['cod_planc'] = $request1[0]['codplan'];
				$request[$i]['id_modalidad'] = $request1[0]['modalidad'];
				$request[$i]['tipo_contrato'] = $request1[0]['tipo_contrato'];
				$request[$i]['duracion'] = $request1[0]['duracionest'];
				$sql2 = "SELECT nombre FROM plan_modalidad_seleccion WHERE cpdogp = '{$request1[0]['modalidad']}'";
				$request2 = mysqli_fetch_all(mysqli_query($this->linkbd,$sql2),MYSQLI_ASSOC);
				$request[$i]['Nom_modalidad'] = $request2[0]['nombre'];
			}
			return $request;
		}
		public function getData(){
			if(!empty($_SESSION)){
				$arrData = array(
					"consecutivo"=>$this->selectConsecutivo(),
				);
				echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectConsecutivo(){
			$vigusu = $_POST['vigencia'];
			$sql = "SELECT MAX(codigo) AS max FROM ccp_registro_contrato WHERE vigencia = '$vigusu'";
			$result = mysqli_fetch_all(mysqli_query($this->linkbd, $sql), MYSQLI_ASSOC); 
			$maxId = $result[0]['max']; 
			return $maxId + 1; 
		}		
		public function iniTerceros(){
			if(!empty($_SESSION)){
				$arrData = array(
					"terceros" =>$this->selectTerceros()
				);
				echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
			}
			die();
		}
		public function selectTerceros(){
			$sql = "SELECT CONCAT(razonsocial,' ',nombre1,' ',nombre2,' ',apellido1,' ',apellido2) AS nombre, cedulanit AS documento, direccion, email, telefono, celular FROM terceros WHERE estado = 'S'";
			$request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
			return $request;
		}
		public function idregistrocontratos(){
			$sql = "SELECT MAX(id) as max_id FROM ccp_registro_contrato"; 
			$request = mysqli_fetch_all(mysqli_query($this->linkbd, $sql), MYSQLI_ASSOC); 
			$maxId = $request[0]['max_id']; 
			return $maxId + 1; 
		}
		public function guardar(){
			if(!empty($_SESSION)){
				
				$vaid = $this->idregistrocontratos();
				$vaConsecutivo = $_POST['sConsecutivo'];
				$vaContrato = $_POST['sContrato'];
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['sFecha'],$fecha);
				$vaFecha = "$fecha[3]-$fecha[2]-$fecha[1]";
				$vigencia = $fecha[3];
				$vaDiscodigo = $_POST['sDiscodigo'];
				$vaDisobjeto = $_POST['sDisobjeto'];
				$vaTerdocumento = $_POST['sTerdocumento'];
				$vaDisidpaa = $_POST['sDisidpaa'];
				$vaDiscodpaa = $_POST['sDiscodpaa'];
				$vaDismodalidad = $_POST['sDismodalidad'];
				$vaDistipoContrato = $_POST['sDistipoContrato'];
				$vaDisvalor = $_POST['sDisvalor'];
				$vaAnexos = $_POST['sAnexos'];
				$vaConcepto = $_POST['sConcepto"'];
				$vaGarantias = $_POST['sGarantias'];
				$vaPlazo = $_POST['sPlazo'];
				$vaclistaItems = isset($_POST["clistaItems"]) ? json_decode($_POST["clistaItems"], true) : array();
				$this->saveItems(array(
					"listaitems" => json_encode($vaclistaItems),
					"id"=>$vaid  
				));
				$request = $this->insertData(array(
					"id"=>$vaid, 
					"consecutivo"=>$vaConsecutivo, 
					"contrato"=>$vaContrato, 
					"fecha"=>$vaFecha, 
					"vigencia"=>$vigencia, 
					"codigo"=>$vaDiscodigo,  
					"objeto"=>$vaDisobjeto,
					"tercero"=>$vaTerdocumento , 
					"idpaa"=>$vaDisidpaa, 
					"codpaa"=>$vaDiscodpaa, 
					"modalidad"=>$vaDismodalidad, 
					"tcontrato"=>$vaDistipoContrato , 
					"valorcdp"=>$vaDisvalor, 
					"anexos"=>$vaAnexos,
					"concepto"=>$vaConcepto, 
					"garantias"=>$vaGarantias,
					"plazo"=>$vaPlazo
				));
				if(is_numeric($request) && $request > 0 ){
					$arrResponse = array("status" => true, "msg" => "Datos guardados.");
				} else {
					$arrResponse = array("status" => false, "msg" => "Ha ocurrido un error, intente de nuevo.");
				}
				echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
			}
		}
		public function saveItems($arrData) {
			$id_rad = $arrData['id'];
			$listaitems = json_decode($arrData['listaitems'], true);
			foreach ($listaitems as $index => $item) {
				$id = selconsecutivo('ccp_registro_contrato_det', 'id');
				$descripcion = isset($item['rDescripcion']) ? $item['rDescripcion'] : '';
				$unidad = isset($item['rUnidad']) ? $item['rUnidad'] : '';
				$cantidad = isset($item['rCantidad']) ? $item['rCantidad'] : '';
				$vunitario = isset($item['rvUnitario']) ? $item['rvUnitario'] : '';
				$vtotal = isset($item['rvTotal']) ? $item['rvTotal'] : '';
				$sql = sprintf(
					"INSERT INTO ccp_registro_contrato_det (id, codigo, descripcion, unidad, cantidad, valor_unitario, valor_total) VALUES ('%s', '%s', '%s', '%s', '%s', '%s', '%s')",
					mysqli_real_escape_string($this->linkbd, $id),
					mysqli_real_escape_string($this->linkbd, $id_rad),
					mysqli_real_escape_string($this->linkbd, $descripcion),
					mysqli_real_escape_string($this->linkbd, $unidad),
					mysqli_real_escape_string($this->linkbd, $cantidad),
					mysqli_real_escape_string($this->linkbd, $vunitario),
					mysqli_real_escape_string($this->linkbd, $vtotal)
				);
				mysqli_query($this->linkbd, $sql);
			}
		}
		public function insertData(array $data){
			$this->arrData = $data;
			
			$sql = "INSERT INTO ccp_registro_contrato (id, codigo, contrato, fecha, vigencia, cdp, tercero, id_paa, cod_paa, modalidad, tipo_contrato, valor, plazo, garantias, anexo, objeto, estado) VALUES (
				'{$this->arrData['id']}',
				'{$this->arrData['consecutivo']}',
				'{$this->arrData['contrato']}',
				'{$this->arrData['fecha']}',
				'{$this->arrData['vigencia']}',
				'{$this->arrData['codigo']}',
				'{$this->arrData['tercero']}',
				'{$this->arrData['idpaa']}',
				'{$this->arrData['codpaa']}',
				'{$this->arrData['modalidad']}',
				'{$this->arrData['tcontrato']}',
				'{$this->arrData['valorcdp']}',
				'{$this->arrData['plazo']}',
				'{$this->arrData['garantias']}',
				'{$this->arrData['anexos']}',
				'{$this->arrData['concepto']}',
				'S'
			)";
			$request = intval(mysqli_query($this->linkbd,$sql));
			return $request;
		}
	}
	
?>