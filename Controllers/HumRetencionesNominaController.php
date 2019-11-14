<?php
	require_once('/../Models/HumRetencionesNomina.php');
	require_once('/../conexion.php');
	class HumRetencionesNominaController
	{
		public $allretencionesnomina;
		public $maxretencionesnomina;
		public function __construct()
		{
			
		}
		public function generarAllRetencionesNomina($valorbusqueda,$nombrecampo)
		{
			if($valorbusqueda != ''){$this->allretencionesnomina=HumRetencionesNomina::where($nombrecampo,$valorbusqueda)->get();}
			else {$this->allretencionesnomina=HumRetencionesNomina::all();}
			
		}
		public function generarMaxRetencionesNomina()
		{
			$this->maxretencionesnomina=HumRetencionesNomina::max('id');
		}
	}

?>