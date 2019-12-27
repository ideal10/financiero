<?php
require_once ('/../Models/ActicrearactDetResponsable.php');
require_once ('/../Models/HumFuncionarios.php');
require_once ('/../Models/ActiTrasladosResp.php');
require_once ('/../conexion.php');

/**
 * Clase controlador con funciones para los activos fisicos
 * Importa modelos relacionados a los activos
 */
class  ActiActivosFisicosController{

	public function __construct(){}

	public function buscarActivoFisico($datos=''){
		$resActivoFisico = array('tercero'=>'21177519', 'placa'=>1100010014, 'estado'=> 'S');
		/*if(is_array($datos)){
			$resActivoFisico = ActicrearactDetResponsable::where($datos['id'])->first();
		}*/
		if($resActivoFisico != null){
			$condiciones=[
				'item' => 'DOCTERCERO',
				'descripcion' => $resActivoFisico['tercero']
			];
			$resActivoFisico = $this->buscarFuncionario($condiciones, 'buscarResponsable');
		}
		return $resActivoFisico;
	}

	public function buscarActivoFisicoResponsable($datos=''){
		$retoActivoFisico = null;
		$retoActivoFisico['codfun'] = $datos[0]['codfun'];
		$retoActivoFisico['codter'] = $datos[0]['descripcion'];
		$condiciones=[
			'item' => 'NOMTERCERO',
			'codfun' => doubleval($datos[0]['codfun'])
		];
		$resActivoFisico = $this->buscarFuncionario($condiciones);
		$retoActivoFisico['nomter'] = $resActivoFisico[0]['descripcion'];
		return $retoActivoFisico;
	}

	public function buscarFuncionario($datos='', $funcion=null){
		$resFuncionario = null;
		if(is_array($datos)){
			$resFuncionario = HumFuncionarios::where($datos)->get();
		}

		if($funcion!=null && $funcion=='buscarResponsable')
			return $this->buscarActivoFisicoResponsable($resFuncionario);
		else
			return $resFuncionario;
	}

	public function buscarHistorialActivo($datos=''){
		$resHistorial = null;
		if(is_array($datos)){
			$resHistorial = ActiTrasladosResp::where('activo', $datos['activo'])->get();
		}
		return $resHistorial;
	}

	public function guardarTrasladoActivo($datos=''){
		$verifActiTrasladosResp = null;
		if(is_array($datos)){
			$fecha = [];
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/",$datos['fecha'],$fecha);

			$almActiTrasladosResp = new ActiTrasladosResp();
			$almActiTrasladosResp -> activo = $datos['activo'];
			$almActiTrasladosResp -> fecha = "$fecha[3]-$fecha[2]-$fecha[1]";
			$almActiTrasladosResp -> elaborado = $datos['elaborado'];
			$almActiTrasladosResp -> origen = $datos['origen'];
			$almActiTrasladosResp -> destino = $datos['destino'];
			$almActiTrasladosResp -> estado = $datos['estado'];
			$almActiTrasladosResp -> motivo = $datos['motivo'];

			$verifActiTrasladosResp = $almActiTrasladosResp->save();
			if($verifActiTrasladosResp == 1)
				return 0;
		}
	}
}
