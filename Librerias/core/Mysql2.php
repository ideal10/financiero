<?php
	require_once BASE_URL.'/Librerias/core/Conexion.php';
	class Mysql2 extends Conexion {
		private $conexion;
		private $strquery;
		private $arrValues;

		function __construct($base="",$user=""){
			$this->conexion = new Conexion($base,$user);
			$this->conexion = $this->conexion->conect();
		}

		//Insertar un registro
		public function insert(string $query, array $values){
			$this->strquery = $query;
			$this->arrValues = $values;
			$insert = $this->conexion->prepare($this->strquery);
			$resInsert = $insert->execute($this->arrValues);
			if($resInsert)
			{
				$lastInsert = $this->conexion->lastInsertId();
			}else{
				$lastInsert = 0;
			}
			return $lastInsert;
		}
		//Busca un registro
		public function select(string $query)
		{
			$this->strquery = $query;
			$result = $this->conexion->prepare($this->strquery);
			$result->execute();
			$data = $result->fetch(PDO::FETCH_ASSOC);
			return $data;
		}
		//Devuelve todos los registros
		public function select_all(string $query)
		{
			$this->strquery = $query;
			$result = $this->conexion->prepare($this->strquery);
			$result->execute();
			$data = $result->fetchall(PDO::FETCH_ASSOC);
			return $data;
		}
		//Actualiza registros
		public function update(string $query, array $values)
		{
			$this->strquery = $query;
			$this->arrValues = $values;
			$update = $this->conexion->prepare($this->strquery);
			$resExecute = $update->execute($this->arrValues);
			return $resExecute;
		}
		//Eliminar un registros
		public function delete(string $query)
		{
			$this->strquery = $query;
			$result = $this->conexion->prepare($this->strquery);
			$del = $result->execute();
			return $del;
		}

		//Truncar una tabla
		public function truncate(string $query) {
			$this->strquery = $query;
			$truncate = $this->conexion->prepare($this->strquery);
			$respTruncate = $truncate->execute();	
			return $respTruncate;
		}

		public function select_all2(string $query, $params = array()) {
			$this->strquery = $query;
			$stmt = $this->conexion->prepare($this->strquery);
			if (!empty($params)) {
				foreach ($params as $key => $value) {
					$stmt->bindValue($key, $value);
				}
			}
			$stmt->execute();
			return $stmt->fetchAll(PDO::FETCH_ASSOC);
		}

		//Eliminar un registros
		public function delete2(string $query, $params = []) {
			$this->strquery = $query;
			$result = $this->conexion->prepare($this->strquery);
			$del = $result->execute($params);
			return $del;
		}
	}
?>
