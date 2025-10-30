<?php
	require_once BASE_URL.'/Librerias/core/Conexion.php';
	/**
	 * Ejemplos para usar esta clase
	 *
	 * Para insertar datos:
	 *
	 * $obj = new Mysql();
	 * $sql = "INSERT INTO tabla(nombre,apellido) VALUES(?,?);
	 * $arrData = array("Fulano","Mengano");
	 * $request = $obj->insert($sql,$arrData); Devuelve el id de la fila insertada
	 *
	 * $sql = "SELECT * FROM TABLA";
	 * $obj->select_all($sql) Para llamar varias filas
	 *
	 * $sql = "SELECT * FROM TABLA WHERE id = 1;
	 * $obj->select($sql) Para llamar una fila
	 *
	 * Para actualizar datos y devolvera 1 si se actualizó correctamente:
	 *
	 * $sql = "UPDATE tabla SET nombre = ?,apellido=?;
	 * $arrData = array("Mengano","Méndez");
	 * $request = $obj->update($sql,$arrData);
	 *
	 * Para eliminar datos:
	 *
	 * $sql = "DELETE FROM tabla WHERE nombre = 'Mengano';
	 * $request = $obj->delete($sql); // devuelve 'ok'
	 *
	 * Para truncar una tabla:
	 * $sql "TRUNCATE TABLE nombre_tabla";
	 * $request = $obj->truncate($sql); //devuelve true
	 *
	 * Para seleccionar registros con parametros para evitar inyección de código
	 * $sql = "SELECT campos FROM nombre_tabla WHERE cuenta = :cuenta AND fecha = :fechaf";
	 * params = array(
	 * 	':cuenta' => $cuenta,
	 * 	':fechaf' => $fechaf
	 * );
	 * $request = $this->select_all_conParametros($sql, $params);
	 *
	 * para eliminar un registros con parametros para evitar inyección de código
	 * public function delete_conParametros(string $query, $params = []) {
	 * 	$this->strquery = $query;
	 *	$result = $this->conexion->prepare($this->strquery);
	 * 	$del = $result->execute($params);
	 * 	return $del;
	 * }
	 * $this->delete_conParametros($sql, $params);
	 */
	class Mysql extends Conexion
	{
		private $conexion;
		private $strquery;
		private $arrValues;

		function __construct($base="",$user="")
		{
			$this->conexion = new Conexion($base,$user);
			$this->conexion = $this->conexion->conect();
		}
        private function getColumnsError(Exception $e){
            $chars = str_split($this->strquery);
            $arrColumns = array_filter($chars,function($e){return $e=="?";});
            $totalChars = count($chars);
            $totalColumns = count($arrColumns);
            $totalValues = count($this->arrValues);
            $totalDifference = abs($totalColumns-$totalValues);
            $cont = 0;
            for ($i=0; $i < $totalChars ; $i++) {
                if($chars[$i] == "?"){
                    $value = gettype($this->arrValues[$cont]) == "string" ? "'".$this->arrValues[$cont]."'" : $this->arrValues[$cont];
                    $chars[$i] = $value;
                    $cont++;
                }
            }
            $chars = implode($chars);
            throw new Exception($e->getMessage().": columns = $totalColumns, sent values = $totalValues, difference = $totalDifference, failed query = $chars");
        }
		//Insertar un registro
		public function insert(string $query, array $values)
		{
			$this->strquery = $query;
			$this->arrValues = $values;
            $insert = 0;
            try {
                $insert = $this->conexion->prepare($this->strquery);
                $insert->execute($this->arrValues);
				$id = $this->conexion->lastInsertId();
				if($id == 0){
					$id = $insert->rowCount();
				}
			    return $id;
            } catch (Exception  $e) {
                $this->getColumnsError($e);
            }

		}
		//Busca un registro
		public function select(string $query){	
			$data = [];
			try {
				$this->strquery = $query;
				$result = $this->conexion->prepare($this->strquery);
				$result->execute();
				$data = $result->fetch(PDO::FETCH_ASSOC);
			} catch (\Throwable $th) {
				//throw $th;
			}
			return $data;
		}
		//Devuelve todos los registros
		public function select_all(string $query){
			$data = [];
			try {
				$this->strquery = $query;
				$result = $this->conexion->prepare($this->strquery);
				$result->execute();
				$data = $result->fetchall(PDO::FETCH_ASSOC);
			} catch (\Throwable $th) {
				//throw $th;
			}
			return $data;
		}
		//Actualiza registros
		public function update(string $query, array $values)
		{
			$this->strquery = $query;
			$this->arrValues = $values;
            $update = 0;
            try {
                $update = $this->conexion->prepare($this->strquery);
			    return $update->execute($this->arrValues);
            } catch (Exception  $e) {
                $this->getColumnsError($e);
            }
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

		//Seleccionar registros con parametros para evitar inyección de código
		public function select_all_conParametros(string $query, $params = array()) {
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

		//Eliminar un registros con parametros para evitar inyección de código
		public function delete_conParametros(string $query, $params = []) {
			$this->strquery = $query;
			$result = $this->conexion->prepare($this->strquery);
			$del = $result->execute($params);
			return $del;
		}
	}
?>
