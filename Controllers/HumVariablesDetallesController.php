<?php
	require_once '/../Models/Humvariablesdetalles.php';
	require_once '/../conexion.php';
	class HumVariablesDetallesController
	{
		public $allHumvariablesdetalles;
		public $maxHumvariabledetalles;
		public $minHumvariabledetalles;
		public function generarAllHumVariablesDetalles($valorbusqueda='',$nombrecampo='')
		{
			if(is_array($valorbusqueda))//CUANDO LA CONSULTA APLICA MAS DE UNA CONDICION
			{
				$condiciones ='';
				$tcondi=count($valorbusqueda);
				switch ($tcondi)
				{
					case 2: $condiciones = [$nombrecampo[0] => $valorbusqueda[0], $nombrecampo[1] => $valorbusqueda[1]];break;
					case 3: $condiciones = [$nombrecampo[0] => $valorbusqueda[0], $nombrecampo[1] => $valorbusqueda[1], $nombrecampo[2] => $valorbusqueda[2]];break;
					case 4: $condiciones = [$nombrecampo[0] => $valorbusqueda[0], $nombrecampo[1] => $valorbusqueda[1], $nombrecampo[2] => $valorbusqueda[2], $nombrecampo[3] => $valorbusqueda[3]];break;
				}
				$this->allHumvariablesdetalles=Humvariablesdetalles::where($condiciones)->get();
			}
			else //CUANDO LA CONSULTA LLAMA A TODOS O APLICA UNA SOLA CONDICION 
			{
				if($valorbusqueda != ''){$this->allHumvariablesdetalles=Humvariablesdetalles::where($nombrecampo,$valorbusqueda)->get();}
				else {$this->allHumvariablesdetalles=Humvariablesdetalles::all();}
			}
		}
		public function generarMaxHumVariablesDetalles()
		{
			$this->maxHumvariabledetalles=Humvariablesdetalles::max('id_det');
		}
		public function generarMinHumVariablesDetalles()
		{
			$this->minHumvariabledetalles=Humvariablesdetalles::min('id_det');
		}
	}
?>