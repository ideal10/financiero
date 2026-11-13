<?php
require_once BASE_URL.'/Librerias/core/Helpers.php';
class Conexion{
	private $conect;

	public function __construct($base="",$user="",$password=""){
        $arrData = \App\Database::configFor($base ?: null, $base == "" ? null : $user);
        $strBase = $arrData['database'];
        $strUserName = $arrData['username'];
        $strHostName = $arrData['host'];
        $strPassword = $password=="" ? $arrData['password'] : $password;
		$connectionString = "mysql:host=". $strHostName.";port=". $arrData['port'].";dbname=". $strBase.";charset=utf8";
		$options = [
			\Pdo\Mysql::ATTR_INIT_COMMAND => "SET lc_time_names='es_CO'",
			PDO::ATTR_PERSISTENT => false,
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			// PHP 8.1+ returns ints/floats natively; keep PHP 7 string results.
			PDO::ATTR_STRINGIFY_FETCHES => true,
		];
		try{
			$this->conect = new PDO($connectionString,  $strUserName,  $strPassword,$options);
			$this->conect->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

			$this->conect->exec("SET SESSION sql_mode=''");
        	$this->conect->exec("SET lc_time_names='es_CO'");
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
