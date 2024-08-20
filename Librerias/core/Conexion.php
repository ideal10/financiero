<?php
require_once '../../comun.inc';
class Conexion{
    private $arrData;
	private $conect;

	public function __construct(){
        $this->arrData = datosiniciales();
		$connectionString = "mysql:host=". $this->arrData[1].";dbname=". $this->arrData[0].";charset=utf8";
		$options = array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET lc_time_names='es_CO'");
		try{
			$this->conect = new PDO($connectionString,  $this->arrData[2],  $this->arrData[3],$options);
			$this->conect->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		    //echo "conexión exitosa";
		}catch(PDOException $e){
			$this->conect = 'Error de conexión';
		    echo "ERROR: " . $e->getMessage();
		}
	}

	public function conect(){
		return $this->conect;
	}
}

?>
