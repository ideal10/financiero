<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class ReciboImpuestoModel extends Mysql{
        public function getAllLiquidacionImpuestos($txt_search, $pagina_actual, $paginacion) {
            $limit = $search = "";

            if ($paginacion <> "") {
                $inicio = ($pagina_actual - 1) * $paginacion;
                $limit = "LIMIT $inicio, $paginacion";
            }

            if ($txt_search <> "") {
                $search = "AND id LIKE '$txt_search' OR placa LIKE '$txt_search%' OR propietario LIKE '$txt_search%' ";
            }

            $sql_liquidaciones = "SELECT id, fecha, placa, propietario, total_pago FROM trans_impuesto_cab WHERE estado = 'S' $search ORDER BY id DESC $limit";
            $row_liquidaciones = $this->select_all($sql_liquidaciones);

            foreach ($row_liquidaciones as $i => $liquidacion) {
                $row_liquidaciones[$i]["nombre"] = getNombreTercero($liquidacion["propietario"]);
            }

            $sql_total = "SELECT COUNT(*) AS total FROM trans_impuesto_cab WHERE estado = 'S' $search";
            $row_total = $this->select($sql_total)["total"];

            return array("liquidaciones"=>$row_liquidaciones,"total"=>$row_total);
        }

        public function getCuentasBancoTransito(){
            $con = new Mysql();
            $sql = "SELECT TB2.razonsocial as nombre,TB1.cuenta,TB1.ncuentaban as cuenta_banco,TB1.tipo, TB1.tercero
            FROM tesobancosctas TB1
            INNER JOIN terceros TB2
            ON TB1.tercero = TB2.cedulanit
            INNER JOIN cuentasnicsp TB3
            ON TB1.cuenta=TB3.cuenta
            WHERE TB1.estado='S' AND TB1.ncuentaban = '085030000195'";
            $request = $con->select_all($sql);
            return $request;
        }
    }
?>
