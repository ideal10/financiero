<?php
	require_once '/../Models/HumRetencionesNomina.php';
	require_once '/../conexion.php';
	class HumRetencionesNominaController
	{
		public $allretencionesnomina;
		public $maxretencionesnomina;
		public $minretencionesnomina;
		public $saveretencionesnomina;
		public function __construct(){}
		public function generarAllRetencionesNomina($valorbusqueda='',$nombrecampo='')
		{
			if($valorbusqueda != ''){$this->allretencionesnomina=HumRetencionesNomina::where($nombrecampo,$valorbusqueda)->get();}
			else {$this->allretencionesnomina=HumRetencionesNomina::all();}
		}
		public function generarMaxRetencionesNomina()
		{
			$this->maxretencionesnomina=HumRetencionesNomina::max('id');
		}
		public function generarMinRetencionesNomina()
		{
			$this->minretencionesnomina=HumRetencionesNomina::min('id');
		}
		public function guardarRetencinesNomina($fecha1,$tiporetencion,$docfuncionario,$nomfuncionario,$salbasico,$valorretencion, $mes, $vigencia)
		{
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/",$fecha1,$fecha);
			$fechaf="$fecha[3]-$fecha[2]-$fecha[1]";
			$maxretencionesnomina=HumRetencionesNomina::max('id');
			$maxretencionesnomina+=1;
			$almretencionesnomina = new HumRetencionesNomina();
			$almretencionesnomina -> id = $maxretencionesnomina;
			$almretencionesnomina -> fecha = $fechaf;
			$almretencionesnomina -> tiporetencion = $tiporetencion;
			$almretencionesnomina -> docfuncionario = $docfuncionario;
			$almretencionesnomina -> nomfuncionario = $nomfuncionario;
			$almretencionesnomina -> salbasico = $salbasico;
			$almretencionesnomina -> valorretencion = $valorretencion;
			$almretencionesnomina -> mes = $mes;
			$almretencionesnomina -> vigencia = $vigencia;
			$almretencionesnomina -> estadopago = 'N';
			$almretencionesnomina -> estado = 'S';
			$this-> saveretencionesnomina = $almretencionesnomina -> save();
		}
	}
?>