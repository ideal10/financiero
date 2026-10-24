<?php

class EstratosModel extends Mysql {
    public function __construct(){
        parent::__construct();
    }

    /**
     * Obtiene la lista completa de estratos almacenados en la base de datos.
     * 
     * @return array Devuelve un objeto con los datos seleccionados.
    */
    public function getEstratos() {
        $sqlEstratos = "
            SELECT 
                id, 
                descripcion AS nombre, 
                tipo, 
                estado 
            FROM srvestratos 
            ORDER BY id ASC
        ";
        $resultEstratos = $this->select_all($sqlEstratos);
        foreach ($resultEstratos as &$estrato) {
            $estrato['estado'] = ($estrato['estado'] === 'S') ? true : false;
        }
        unset($estrato);
        return $resultEstratos;
    }

    /**
     * Actualiza el estado de un estrato entre S o N
     * @param int $id - Identificador único del estrato
     * @param string $estado Nuevo estado del estrato, puede ser "S" o "N".
     * 
     * @return int Número de filas afectadas por la actualización.
    */
    public function actualizaEstadoEstrato(int $id, string $estado) {
        $sqlCambioEstado = "UPDATE srvestratos SET estado = ? WHERE id = $id";
        $resultCambioEstado = $this->update($sqlCambioEstado, ["$estado"]);
        return $resultCambioEstado;
    }
}