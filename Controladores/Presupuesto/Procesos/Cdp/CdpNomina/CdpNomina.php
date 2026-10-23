<?php
	class CdpNomina extends Controllers {
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/ccp-cdp-buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/principal/modulo/presupuesto-ccpet"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/cdp/nomina/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/ccp-gestioncdp"],
                ];
                $data['titulo_pagina'] = "CDP de nómina";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "ccpet";
                $data['js'] = "/Presupuesto/Procesos/Cdp/cdp_nomina.js";
                $this->view->getView($this,"cdp-nomina-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
		/* crear */
		public function get() {
			if (!empty($_SESSION)) {
				$arrResponse = array(
					"tiposDeMovimiento" => $this->model->get_tiposDeMovimiento(),
					"solicitudes" => $this->model->get_solicitudes()
				);
				echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
			}
			die();
		}
		public function dataSolicitud() {
			if (!empty($_SESSION)) {
				$nomina = $_POST['nomina'];
				$vigenCDP = $_POST['vigencia'];
				$arrResponse = array(
					"dataSolicitud" => $this->model->get_data_solicitud($nomina,$vigenCDP)
				);
				echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
			}
			die();
		}
		public function obtenerFuentes() {
			if (!empty($_SESSION)) {
				$tipoGasto = $_POST['tipoGasto'];
				$proyecto = $_POST['proyecto'];
				$programatico = $_POST['programatico'];
				$cuentaPresu = $_POST['cuentaPresu'];
				$meta = $_POST['meta'];
				$arrResponse = array(
					"dataFuentes" => $this->model->get_data_fuentes($tipoGasto, $proyecto, $programatico, $cuentaPresu,$meta)
				);
				echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
			}
			die();
		}
		public function getSaldo(){
			if($_SESSION){
				if($_POST){
					$saldoParametros = [
						"cuenta"=>strClean($_POST['rubro']),
						"fuente"=>strClean($_POST['fuente']),
						"tipo_presupuesto"=>intval($_POST['tipo_presupuesto']),
						"dependencia"=>strClean($_POST['seccion_presupuestal']),
						"medio_pago"=>"CSF",
						"vig_gasto"=>1,
						"bpin"=>strClean($_POST['bpin']),
						"indicador"=>strClean($_POST['indicador']),
						"vigencia"=>strClean($_POST['vigenCDP']),
						"meta"=>'',
						//"con"=>$this->model
					];
					//$saldo = saldoRubroGastoCcpet($saldoParametros);
					$saldo = $this->model->saldoRubroGastoCcpetCache($saldoParametros);
					echo json_encode(["saldo"=>$saldo],JSON_UNESCAPED_UNICODE);
				}
			}
			die();
		}
		
		public function save() {
			if (!empty($_SESSION)) {
				$data = json_decode($_POST['data'], true);
				$cab = [
					"fecha" => $data['fecha'],
					"vigencia" => $data['vigencia'],
					"solicitud" => $data['solicitud'],
					"solicitante" => $data['solicitante'],
					"objeto" =>$data['objeto'],
					"valor" => $data['valor']
				];
				$itemsR = $data['itemsR'];
				$itemsG = $data['itemsG'];
				try {
					$this->model->beginTransaction();
					$id = $this->model->insert_cab($cab, $itemsR, $itemsG);
	
					if ($id > 0) {
						$arrResponse = array( "status" => true, "msg" => "Guardado exitoso!", "id" => $id);
					} else {
						$arrResponse = array( "status" => false, "msg" => "Error en guardado!");
					}
					$this->model->commit();
				} catch (Exception $e) {
					$this->model->rollback();
					$arrResponse = array( "status" => false, "msg" => "Error en guardado!" ,"error"=>$e->getMessage());
				}
				
				echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);    
			}
			die();
		}
	}

?>