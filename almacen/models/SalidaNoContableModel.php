<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    // ini_set('display_errors', '1');
    // ini_set('display_startup_errors', '1');
    // error_reporting(E_ERROR);
    class SalidaNoContableModel extends Mysql{
        public function getAllBodegas() {
            $sql_bodegas = "SELECT id_cc AS id, nombre FROM almbodegas WHERE estado = 'S'";
            $row_bodegas = $this->select_all($sql_bodegas);
            return $row_bodegas;
        }

        public function getAllTerceros($txtSearch, $limitePagina, $paginaActual) {
            $limit = $inicio = "";

            $inicio = ($paginaActual - 1) * $limitePagina;

            if ($limitePagina != "") {
                $limit = "LIMIT $inicio, $limitePagina";
            }

            $sql = "SELECT *,CASE WHEN razonsocial IS NULL OR razonsocial = ''
            THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
            ELSE razonsocial END AS nombre
            FROM terceros WHERE cedulanit LIKE '$txtSearch%'
            OR CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial) LIKE '%$txtSearch%' $limit";
            $row = $this->select_all($sql);

            $sqlTotal = "SELECT COUNT(*) AS total
            FROM terceros WHERE cedulanit LIKE '$txtSearch%'
            OR CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial) LIKE '%$txtSearch%'";
            $totalRegistros = $this->select($sqlTotal)["total"];
            $totalPages = intval($totalRegistros > 0 ? ceil($totalRegistros/$limitePagina) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            return array("data"=>$row,"total"=>$totalPages);
        }

        public function getAllArticulos($bodega_id) {
            $sql_inventario = "SELECT 
            det.cod_articulo,
            SUM(det.cantidad_entrada) AS total_cantidad_entrada,
            SUM(det.cantidad_entrada * det.valor_unitario) AS total_valor_entradas,
            SUM(det.cantidad_salida) AS total_cantidad_salida,
            SUM(det.cantidad_salida * det.valor_unitario) AS total_valor_salidas
            FROM alm_registro_no_contable_det det
            JOIN alm_registro_no_contable cab ON det.registro_id = cab.id
            WHERE det.bodega = '$bodega_id' AND cab.estado = 'S'
            GROUP BY det.cod_articulo 
            ORDER BY det.id";
            $row_inventario = $this->select_all($sql_inventario);
            
            foreach ($row_inventario as $key => $inventario) {
                $cantidad_saldo = (int) ($inventario["total_cantidad_entrada"] - $inventario["total_cantidad_salida"]);
                $valor_total_saldo = round(($inventario["total_valor_entradas"] - $inventario["total_valor_salidas"]), 2);
                $valor_unitario = round(($valor_total_saldo / $cantidad_saldo), 2);
                $row_inventario[$key]["cantidad_saldo"] = (int) $cantidad_saldo;
                $row_inventario[$key]["valor_unitario_saldo"] = $valor_unitario;
                $row_inventario[$key]["nombre_articulo"] = $this->getNombreArticulo($inventario["cod_articulo"]);
                $row_inventario[$key]["unidad"] = $this->getUnidadArticulo($inventario["cod_articulo"]);
                $row_inventario[$key]["modelo"] = $this->getModelo($inventario["cod_articulo"]);
            }

            $row_inventario = array_filter($row_inventario, function($inv) {
                return $inv["cantidad_saldo"] != 0;
            });

            $row_inventario = array_values($row_inventario); // Reinicia los índices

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

        public function getModelo($cod_articulo) {
            $sql_modelo = "SELECT modelo FROM alm_registro_no_contable_det WHERE cod_articulo = $cod_articulo AND cantidad_entrada > 0 ORDER BY id DESC";
            $modelo = $this->select($sql_modelo)["modelo"];
            return $modelo;
        }

        public function getConsecKardex($tipo_mov) {
            $sql = "SELECT IFNULL(MAX(consecutivo), 0) + 1 AS consecutivo FROM alm_registro_no_contable WHERE tipo_mov = $tipo_mov";
            return $this->select($sql)["consecutivo"];
        }

        public function insertSalidaNoContable($form) {
            $sql = "INSERT INTO alm_registro_no_contable (tipo_mov, consecutivo, fecha, valor_total, observaciones, tercero_destinatario, estado) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $data = [2, $form["consecutivo"], $form["fecha"], $form["valor_total"], $form["observaciones"], $form["tercero_destinatario"], 'S'];
            $id = $this->insert($sql, $data);

            $sql_funcion = "SELECT id FROM alm_funciones WHERE nombre = 'Salida No Contable'";
            $funcion = $this->select($sql_funcion);

            insertAuditoria("alm_auditoria","alm_funciones_id",$funcion["id"],"Crear",$id);
            return $id;
        }

        public function insertSalidaNoContableDet($id, $items) {
            $sql = "INSERT INTO alm_registro_no_contable_det (registro_id, cod_articulo, modelo, bodega, cantidad_salida, valor_unitario, valor_total) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $inserciones_exitosas = 0;

            foreach ($items as $key => $item) {
                $data = [
                    $id,
                    $item["cod_articulo"],
                    $item["modelo"],
                    $item["bodega"],
                    $item["cantidad_salida"],
                    $item["valor_unitario"],
                    $item["valor_total"],
                ];

                if ($this->insert($sql, $data)) {
                    $inserciones_exitosas++;
                }
            }

            if ($inserciones_exitosas === count($items)) {
                return true;
            } else {
                $sql_cab = "DELETE FROM alm_registro_no_contable WHERE id = $id";
                $sql_det = "DELETE FROM alm_registro_no_contable_det WHERE registro_id = $id";
                $this->delete($sql_cab);
                $this->delete($sql_det);
                return false;
            }
        }

        public function getDataSearch($pagina_actual, $limite_pagina, $fecha_ini, $fecha_fin, $txt_search) {
            $limit = $fecha = $search = $inicio = "";
            
            $inicio = ($pagina_actual - 1) * $limite_pagina;

            if ($limite_pagina != "") {
                $limit = "LIMIT $inicio, $limite_pagina";
            }

            if ($fecha_ini != "" && $fecha_fin != "") {
                $fecha = "AND alm.fecha BETWEEN '$fecha_ini' AND '$fecha_fin' ";
            }

            if ($txt_search != "") {
                $search = "AND (alm.consecutivo = '$txt_search' OR alm.observaciones LIKE '%$txt_search%')";
            }

            $sql_cab = "SELECT alm.consecutivo, alm.fecha, alm.valor_total, alm.observaciones, alm.estado, alm.id
            FROM alm_registro_no_contable AS alm
            WHERE alm.tipo_mov = 2 $fecha $search
            ORDER BY alm.id DESC $limit";
            $row_cab = $this->select_all($sql_cab);

            $sql_total = "SELECT COUNT(*) AS total_row
            FROM alm_registro_no_contable AS alm
            WHERE alm.tipo_mov = 2 $fecha $search";
            $total_registros = $this->select($sql_total)["total_row"];
            $totalPages = intval($total_registros > 0 ? ceil($total_registros/$limite_pagina) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            return array("data"=>$row_cab,"total"=>$totalPages);
        }

        public function anulaSalidaNoContable($id) {
            $sql = "UPDATE alm_registro_no_contable SET estado = ? WHERE id = $id";
            $this->update($sql, ["N"]);

            $sql_funcion = "SELECT id FROM alm_funciones WHERE nombre = 'Entrada No Contable'";
            $funcion = $this->select($sql_funcion);

            insertAuditoria("alm_auditoria","alm_funciones_id",$funcion["id"],"Anular",$id);

            return true;
        }

        public function getDataView($id) {
            $sql_cab = "SELECT consecutivo, fecha, observaciones, valor_total, estado, id FROM alm_registro_no_contable WHERE id = $id";
            $row_cab = $this->select($sql_cab);

            $sql_det = "SELECT det.cod_articulo, det.cantidad_salida, det.valor_unitario, det.valor_total,
            art.nombre AS nombre_articulo, art_det.unidad, bod.nombre AS nombre_bodega, det.modelo
            FROM alm_registro_no_contable_det AS det
            INNER JOIN almarticulos AS art ON CONCAT(grupoinven, codigo) = det.cod_articulo
            INNER JOIN almarticulos_det AS art_det ON art_det.articulo = det.cod_articulo
            INNER JOIN almbodegas AS bod ON bod.id_cc = det.bodega
            WHERE det.registro_id = $id";
            $row_det = $this->select_all($sql_det);
            foreach ($row_det as $key => $det) {    
                $det[$key]["nombre_articulo"] = ucfirst(mb_strtolower($det["nombre_articulo"], 'UTF-8'));
            }

            $sql_consecs = "SELECT id FROM alm_registro_no_contable WHERE tipo_mov = 2";
            $row_consecs = $this->select_all($sql_consecs);

            return array("data_cab"=>$row_cab, "data_det" => $row_det, "consecs" => $row_consecs);
        }
    }
?>
