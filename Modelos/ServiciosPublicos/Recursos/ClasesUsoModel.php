<?php

class ClasesUsoModel extends Mysql {
    public function __construct(){
        parent::__construct();
    }

    /**
     * Obtiene la lista completa de estratos almacenados en la base de datos.
     * 
     * @return array Devuelve un objeto con los datos seleccionados.
    */
    public function getClases() {
        $sqlClasesUso = "
            SELECT 
                id_clase AS id, 
                nombre_clase AS nombre, 
                estado 
            FROM srv_clases 
            ORDER BY id_clase ASC
        ";
        $resultClasesUso = $this->select_all($sqlClasesUso);
        foreach ($resultClasesUso as &$clase) {
            $clase['estado'] = ($clase['estado'] === 'S') ? true : false;
        }
        unset($clase);
        return $resultClasesUso;
    }

    /**
     * Actualiza el estado de un estrato entre S o N
     * @param int $id - Identificador único del estrato
     * @param string $estado Nuevo estado del estrato, puede ser "S" o "N".
     * 
     * @return int Número de filas afectadas por la actualización.
    */
    public function actualizaEstadoClaseUso(int $id, string $estado) {
        $sqlCambioEstado = "UPDATE srv_clases SET estado = ? WHERE id_clase = $id";
        $resultCambioEstado = $this->update($sqlCambioEstado, ["$estado"]);
        return $resultCambioEstado;
    }
}