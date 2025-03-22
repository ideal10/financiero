<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class SalidaNoContableModel extends Mysql{
        public function getAllBodegas() {
            $sql_bodegas = "SELECT id_cc AS id, nombre FROM almbodegas WHERE estado = 'S'";
            $row_bodegas = $this->select_all($sql_bodegas);
            return $row_bodegas;
        }

        public function getAllArticulos($bodega_id) {
            $sql_inventario = "SELECT 
            cod_articulo,
            SUM(cantidad_entrada) AS total_cantidad_entrada,
            SUM(cantidad_entrada * valor_unitario) AS total_valor_entradas,
            SUM(cantidad_salida) AS total_cantidad_salida,
            SUM(cantidad_salida * valor_unitario) AS total_valor_salidas
            FROM alm_registro_no_contable_det 
            WHERE bodega = '$bodega_id'
            GROUP BY cod_articulo 
            ORDER BY id";
            $row_inventario = $this->select_all($sql_inventario);

            foreach ($row_inventario as $key => $inventario) {
                $cantidad_saldo = (int) ($inventario["total_cantidad_entrada"] - $inventario["total_cantidad_salida"]);
                $valor_total_saldo = round(($inventario["total_valor_entradas"] - $inventario["total_valor_salidas"]), 2);
                $valor_unitario = round($valor_total_saldo / $cantidad_saldo);
                $row_inventario[$key]["cantidad_saldo"] = (int) $cantidad_saldo;
                $row_inventario[$key]["valor_unitario_saldo"] = $valor_unitario;
                $row_inventario[$key]["nombre_articulo"] = $this->getNombreArticulo($inventario["cod_articulo"]);
                $row_inventario[$key]["unidad"] = $this->getUnidadArticulo($inventario["cod_articulo"]);
            }

            return $row_inventario;
        }

        public function getNombreArticulo($cod_articulo) {
            $sql = "SELECT nombre FROM almarticulos WHERE CONCAT(grupoinven, codigo) = $cod_articulo";
            $nombre = $this->select($sql)["nombre"];
            return $nombre;
        }

        public function getUnidadArticulo($cod_articulo) {
            $sql_unidad = "SELECT unidad FROM almarticulos_det WHERE articulo = $cod_articulo";
            $unidad = $this->select($sql_unidad)["unidad"];
            return $unidad;
        }
    }
?>
