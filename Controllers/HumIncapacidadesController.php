<?php
require_once ('/../Models/HumIncapacidades.php');
require_once ('/../conexion.php');

class HumIncapacidadesController
{
	public $Humincap;
	public $activarincapasidades;
	public function __construct(){}
	public function generarHumIncapasidades($documento='',$nombre='')
	{
		if($documento != ''){$this->Humincap = HumIncapacidades::where('doc_funcionario', $_POST['numdoc'])->get();}
		elseif($nombre != ''){$this->Humincap = HumIncapacidades::where('nom_funcionario', $_POST['nombrefun'])->get();}
		else {$this->Humincap = HumIncapacidades::orderBy('num_inca','DESC')->get();}
	}
	public function actualizarEstadoIncapasidades($estado)
	{
		$actestadoincapasidades= HumIncapacidades::find($_POST['idestado']);
		$actestadoincapasidades -> estado = $estado;
		$this -> activarincapasidades = $actestadoincapasidades ->save();
	}
}