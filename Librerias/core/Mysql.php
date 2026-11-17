<?php
	require_once BASE_URL.'/Librerias/core/Conexion.php';
	class Mysql extends Conexion
	{
		private $conexion;
		private $strquery;
		private $arrValues;

		public function __construct($base="",$user="",$password="")
		{
			/* $this->conexion = new Conexion($base,$user,$password);
			$this->conexion = $this->conexion->conect(); */

			parent::__construct($base, $user, $password);
			$this->conexion = $this->conect();
		}

		/**
		 * Genera un mensaje de error detallado cuando la cantidad de columnas (placeholders)
		 * no coincide con la cantidad de valores enviados a la consulta preparada.
		 *
		 * @param Exception $e Excepción original capturada durante la ejecución de la consulta.
		 *
		 * @throws Exception Lanza una excepción con un mensaje enriquecido que incluye:
		 *   - Número total de columnas encontradas en la consulta (`?` placeholders)
		 *   - Número total de valores enviados
		 *   - Diferencia entre columnas y valores
		 *   - Consulta SQL reconstruida (con los valores interpolados)
		 *
		 * @return void
		 */
        private function getColumnsError(Exception $e){
            $chars = str_split($this->strquery);
            $arrColumns = array_filter($chars,fn($e) => $e=="?");
            $totalChars = count($chars);
            $totalColumns = count($arrColumns);
            $totalValues = count(is_countable($this->arrValues) ? $this->arrValues : (array) $this->arrValues);
            $totalDifference = abs($totalColumns-$totalValues);
            $cont = 0;
            for ($i=0; $i < $totalChars ; $i++) {
                if($chars[$i] == "?"){
                    $value = gettype($this->arrValues[$cont]) == "string" ? "'".$this->arrValues[$cont]."'" : $this->arrValues[$cont];
                    $chars[$i] = $value;
                    $cont++;
                }
            }
            $chars = implode('', $chars);
            throw new Exception($e->getMessage().": columns = $totalColumns, sent values = $totalValues, difference = $totalDifference, failed query = $chars");
        }
		
		/**
		 * Ejecuta una consulta SQL de tipo INSERT usando una sentencia preparada,
		 * vinculando los valores proporcionados y retornando el ID insertado
		 * o, si no existe autoincremento, la cantidad de filas afectadas.
		 *
		 * @param string $query   Consulta SQL con placeholders "?".
		 * @param array  $values  Valores que reemplazarán los placeholders en la consulta.
		 *
		 * @return int            ID insertado o número de filas afectadas.
		 * @throws Exception      Lanza excepción enriquecida desde getColumnsError() cuando la consulta falla.
		 */
		public function insert(string $query, array $values)
		{
			$this->strquery = $query;
			$this->arrValues = $values;
            $insert = 0;
            try {
				// Echo de la consulta con valores interpolados
                // $consultaConValores = $this->strquery;
                // foreach ($this->arrValues as $valor) {
                //     $valorFormateado = is_string($valor) ? "'" . addslashes($valor) . "'" : $valor;
                //     $consultaConValores = preg_replace('/\?/', $valorFormateado, $consultaConValores, 1);
                // }
                // echo "Consulta INSERT: " . $consultaConValores . "<br>";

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
	
		/**
		 * Ejecuta una consulta SQL de tipo SELECT y retorna la primera fila
		 * del resultado como un arreglo asociativo.
		 *
		 * @param string $query  Consulta SQL completa sin parámetros.
		 * @return array|null    Retorna el primer registro como arreglo asociativo, o null si no existen filas.
		 */

		public function select(string $query,$values=[]){
			$this->strquery = $query;
			$this->arrValues = $values;
        	$result = $this->conexion->prepare($this->strquery);
			$result->execute($this->arrValues);
        	$data = $result->fetch(PDO::FETCH_ASSOC);
        	return $data;
		}
		
		/**
		 * Ejecuta una consulta SQL de tipo SELECT y retorna todas las filas
		 * del resultado como un arreglo de arreglos asociativos.
		 *
		 * @param string $query  Consulta SQL completa sin parámetros.
		 * @return array Arreglo de todas las filas obtenidas. Cada fila es un arreglo asociativo con nombre de columna como índice.
		 */

		public function select_all(string $query,$values=[]){
			$this->strquery = $query;
			$this->arrValues = $values;
        	$result = $this->conexion->prepare($this->strquery);
			$result->execute($this->arrValues);
        	$data = $result->fetchall(PDO::FETCH_ASSOC);
        	return $data;
		}
		
		/**
		 * Ejecuta una consulta SQL de tipo UPDATE usando una sentencia preparada,
		 * vinculando los valores proporcionados y retornando true o false según
		 * el resultado de la ejecución.
		 *
		 * @param string $query   Consulta SQL con placeholders "?".
		 * @param array  $values  Valores que reemplazarán los placeholders.
		 *
		 * @return bool           true en caso de ejecución exitosa, false en fallos controlados por PDO.
		 *
		 * @throws Exception      Lanza una excepción enriquecida desde getColumnsError() cuando ocurre un error en la consulta.
		 */
		public function update(string $query, array $values = [])
		{
			$this->strquery = $query;
			$this->arrValues = $values;
            $update = 0;
            try {
                $hasPositional = strpos($this->strquery, '?') !== false;
                $hasNamed = false;
                foreach (array_keys($this->arrValues) as $k) {
                    if (is_string($k)) {
                        $hasNamed = true;
                        break;
                    }
                }
                if (!$hasPositional && !$hasNamed) {
                    return $this->conexion->exec($this->strquery) !== false;
                }

                $update = $this->conexion->prepare($this->strquery);
			    return $update->execute($this->arrValues);
            } catch (Exception  $e) {
                $this->getColumnsError($e);
            }
		}
		
		/**
		 * Ejecuta una consulta SQL de tipo DELETE usando una sentencia preparada
		 * y retorna un valor booleano indicando si la ejecución fue exitosa.
		 *
		 * @param string $query  Consulta SQL completa sin parámetros.
		 *
		 * @return bool          true si la sentencia se ejecutó con éxito, 
		 * 						 false si ocurrió un error sin excepción.
		 */

		public function delete(string $query,$values=[]){
			$this->strquery = $query;
			$this->arrValues = $values;
			try {
                $result = $this->conexion->prepare($this->strquery);
			    return $result->execute($this->arrValues);
            } catch (Exception  $e) {
                $this->getColumnsError($e);
            }
		}

		/**
		 * Ejecuta una sentencia SQL de tipo TRUNCATE utilizando una consulta
		 * preparada y retorna un valor booleano indicando si la ejecución fue exitosa.
		 *
		 * @param string $query  Sentencia TRUNCATE TABLE, por ejemplo: "TRUNCATE TABLE nombre_tabla;"
		 *
		 * @return bool          true si la tabla fue truncada exitosamente, 
		 * 						 false si ocurrió un error sin excepción.
		 */
		public function truncate(string $query) {
			$this->strquery = $query;
			$truncate = $this->conexion->prepare($this->strquery);
			$respTruncate = $truncate->execute();
			return $respTruncate;
		}

		//Seleccionar registros con parametros para evitar inyección de código
		public function select_all_conParametros(string $query, $params = []) {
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

		/**
		 * Inicia una transacción de base de datos utilizando la conexión PDO.
		 *
		 * @return bool  true si la transacción se inició exitosamente, 
		 * 				 false si ya existía una transacción activa o si ocurrió un error.
		 */
		public function beginTransaction(){
			if(!$this->conexion->inTransaction()){
				return $this->conexion->beginTransaction();
			}
			return true;
		}

		/**
		 * Valida si hay una transacción en curso.
		 *
		 * @return bool  true si existe una transacción, 
		 * 				 false si no existe un transacción.
		 */
		public function inTransaction()
		{
			return $this->conexion->inTransaction();
		}

		/**
		 * Confirma una transacción activa en la base de datos.
		 * 
		 * Si no hay una transacción activa, PDO retornará false.
		 *
		 * @return bool  true si la transacción se confirmó con éxito, 
		 * 				 false si no existe una transacción activa o ocurrió un error.
		 */
		public function commit(){
			if($this->conexion->inTransaction()){
				return $this->conexion->commit();
			}
			return false;
		}

		/**
		 * Revierte una transacción activa, deshaciendo todos los cambios
		 * realizados desde el último beginTransaction().
		 * 
		 * Si no hay una transacción activa, PDO retornará false.
		 *
		 * @return bool  true si la transacción fue revertida correctamente, 
		 * 				 false si no existe una transacción activa o ocurrió un error.
		 */
		public function rollBack(){
			if($this->conexion->inTransaction()){
				return $this->conexion->rollBack();
			}
			return false;
		}

		/**
		 * Ejecuta una operación dentro de una transacción de base de datos.
		 *
		 * Este método:
		 *  - Inicia una transacción llamando a beginTransaction().
		 *  - Ejecuta el callback proporcionado, pasándole la instancia actual
		 *    del objeto como parámetro para permitir llamadas a métodos como
		 *    insert(), update(), delete(), etc.
		 *  - Si el callback se ejecuta sin errores, confirma la transacción con commit().
		 *  - Si ocurre cualquier excepción dentro del callback:
		 *        - revierte la transacción con rollBack(),
		 *        - vuelve a lanzar una excepción con un mensaje descriptivo.
		 *
		 * Es útil para ejecutar varias sentencias SQL que deben funcionar como
		 * una unidad atómica.
		 *
		 * Ejemplo de uso:
		 *   $db->transaction(function($db) {
		 *       $db->insert(...);
		 *       $db->update(...);
		 *   });
		 *
		 * @param callable $callback  Función que contiene las operaciones a ejecutar
		 *                            dentro de la transacción. Recibe la instancia
		 *                            actual como argumento.
		 *
		 * @return mixed              Retorna el valor que devuelva el callback.
		 *
		 * @throws Exception          Si ocurre un error dentro del callback, la
		 *                            transacción se revierte y se lanza una nueva
		 *                            excepción con un mensaje descriptivo.
		 */
		public function getPdo()
		{
			return $this->conexion;
		}

		public function executeDdl(string $query)
		{
			$this->strquery = $query;
			return $this->conexion->exec($query);
		}

		public function getSchemaHelper()
		{
			require_once __DIR__ . '/SchemaHelper.php';
			return new SchemaHelper($this->conexion);
		}

		public function transaction(callable $callback)
		{
			try {
				$this->beginTransaction();
				$result = $callback($this);
				$this->commit();
				return $result;
			} catch (Exception $e) {
				$this->rollBack();
				throw new Exception("Error en transacción: " . $e->getMessage());
			}
		}
	}
?>
