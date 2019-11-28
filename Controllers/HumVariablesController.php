<?php
	require_once '/../Models/Humvariables.php';
	require_once '/../conexion.php';
	class HumVariablesController
	{
		public $allHumvariables='';
		public $maxHumvariable;
		public $minHumvariable;
		public function generarAllHumVariables($valorbusqueda='',$nombrecampo='')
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
				$this->allHumvariables=Humvariables::where($condiciones)->get();
			}
			else //CUANDO LA CONSULTA LLAMA A TODOS O APLICA UNA SOLA CONDICION 
			{
				if($valorbusqueda != ''){$this->allHumvariables=Humvariables::where($nombrecampo,$valorbusqueda)->get();}
				else {$this->allHumvariables=Humvariables::all();}
			}
		}
		public function generarMaxHumVariables()
		{
			$this->maxHumvariable=Humvariables::max('id');
		}
		public function generarMinHumVariables()
		{
			$this->minHumvariable=Humvariables::min('id');
		}
	}
?>