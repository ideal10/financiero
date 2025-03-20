<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class RegistroNoContableModel extends Mysql{
        public function getAllRps($vigencia) {
            $sql_rps = "SELECT idrp, SUM(valor) AS valor FROM ccpetdc_detalle WHERE vigencia = '$vigencia' AND destino_compra = '00' GROUP BY idrp ORDER BY idrp DESC";
            $row_rps = $this->select_all($sql_rps);
            
            foreach ($row_rps as $key => $rp) {
                $sql_objeto = "SELECT detalle FROM ccpetrp WHERE vigencia = $vigencia AND consvigencia = $rp[idrp]";
                $row_objeto = $this->select($sql_objeto);

                $row_rps[$key]["objeto"] = $row_objeto["detalle"];
                $row_rps[$key]["valor"] = round($rp["valor"], 2); 
                $row_rps[$key]["saldo"] = $rp["valor"] - $this->calculaSaldoRp($vigencia, $rp["idrp"]);
            }

            $row_rps = array_filter($row_rps, function($rp) {
                return $rp["saldo"] != 0;
            });
            
            return $row_rps;
        }

        public function calculaSaldoRp($vigencia, $rp) {
            $sql_alm = "SELECT SUM(valor_total) AS valor_total FROM alm_registro_no_contable WHERE rp = $rp AND vig_rp = '$vigencia'";
            $row_alm = $this->select($sql_alm);
            return round($row_alm["valor_total"], 2);
        }

        public function getAllBodegas() {
            $sql_bodegas = "SELECT id_cc AS id, nombre FROM almbodegas WHERE estado = 'S'";
            $row_bodegas = $this->select_all($sql_bodegas);
            return $row_bodegas;
        }
    
        public function getAllArticulos($txt_search, $pagina_actual, $limite_pagina) {
            $limit = $search = $inicio = "";

            $inicio = ($pagina_actual - 1) * $limite_pagina;

            if ($limite_pagina != "") {
                $limit = "LIMIT $inicio, $limite_pagina";
            }

            if ($txt_search != "") {
                $search = "AND CONCAT(grupoinven, codigo) LIKE '$txt_search%' OR nombre LIKE '%$txt_search%'";
            }

            $sql_articulos = "SELECT CONCAT(grupoinven, codigo) AS cod_articulo, nombre FROM almarticulos WHERE estado = 'S' $search $limit";
            $row_articulos = $this->select_all($sql_articulos);

            foreach ($row_articulos as $key => $articulo) {
                $sql_unidad = "SELECT unidad FROM almarticulos_det WHERE articulo = $articulo[cod_articulo]";
                $row_unidad = $this->select($sql_unidad);
                $row_articulos[$key]["unidad"] = $row_unidad["unidad"];
                $lower_name = mb_strtolower($articulo["nombre"], 'UTF-8');
                $name = ucfirst($lower_name);
                $row_articulos[$key]["nombre"] = $name;
            }

            $sql_total = "SELECT COUNT(*) AS total_row FROM almarticulos WHERE estado = 'S' $search";
            $total_registros = $this->select($sql_total)["total_row"];
            $totalPages = intval($total_registros > 0 ? ceil($total_registros/$limite_pagina) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            return array("data"=>$row_articulos,"total"=>$totalPages);
        }

        public function saveRegistroNoContable($form) {
            $sql = "INSERT INTO alm_registro_no_contable (tipo_mov, consecutivo, fecha, rp, vig_rp, valor_total, observaciones, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $data = [
                1,
                $form["consecutivo"],
                $form["fecha"],
                $form["rp"],
                $form["vig_rp"],
                $form["valor_total"],
                $form["observaciones"],
                "S"
            ];

            $id = $this->insert($sql, $data);
            return $id;
        }

        public function saveRegistroNoContableDet($id, $form) {
            $inserciones_exitosas = 0;
            $sql = "INSERT INTO alm_registro_no_contable_det (registro_id, cod_articulo, bodega, marca, modelo, serie, cantidad_entrada, valor_unitario, valor_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            foreach ($form as $form) {
                $data = [
                    $id,
                    $form["cod_articulo"],
                    $form["bodega"],
                    $form["marca"],
                    $form["modelo"],
                    $form["serie"],
                    $form["cantidad_entrada"],
                    $form["valor_unitario"],
                    $form["valor_total"]
                ];

                if ($id = $this->insert($sql, $data)) {
                    $inserciones_exitosas++;
                }
            }

            if ($inserciones_exitosas === count($form)) {
                return true;
            } else {
                $sql = "DELETE FROM alm_registro_no_contable WHERE registro_id = ?";
                $this->delete($sql, $id);
            }
        }
    }
?>
