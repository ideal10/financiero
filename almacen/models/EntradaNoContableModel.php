<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class EntradaNoContableModel extends Mysql{
        public function getAllRps($vigencia) {
            $sql_rps = "SELECT idrp, SUM(valor) AS valor FROM ccpetdc_detalle WHERE vigencia = '$vigencia' AND destino_compra = '00' GROUP BY idrp ORDER BY idrp DESC";
            $row_rps = $this->select_all($sql_rps);
            
            foreach ($row_rps as $key => $rp) {
                $sql_objeto = "SELECT detalle, idcdp FROM ccpetrp WHERE vigencia = $vigencia AND consvigencia = $rp[idrp]";
                $row_objeto = $this->select($sql_objeto);

                $sql_contrato = "SELECT secop_url FROM ccp_registro_contrato WHERE vigencia = $vigencia AND cdp = $row_objeto[idcdp] AND estado != 'N'";
                $row_contrato = $this->select($sql_contrato);

                $row_rps[$key]["objeto"] = $row_objeto["detalle"];
                $row_rps[$key]["codigo_cdp"] = $row_objeto["idcdp"];
                $row_rps[$key]["valor"] = round($rp["valor"], 2); 
                $row_rps[$key]["saldo"] = $rp["valor"] - $this->calculaSaldoRp($vigencia, $rp["idrp"]);
                $row_rps[$key]["url_secop"] = $row_contrato["secop_url"];

            }

            $row_rps = array_filter($row_rps, function($rp) {
                return $rp["saldo"] != 0;
            });

            $row_rps = array_values($row_rps); // Reinicia los índices
            
            return $row_rps;
        }

        public function calculaSaldoRp($vigencia, $rp) {
            $sql_alm = "SELECT SUM(valor_total) AS valor_total FROM alm_registro_no_contable WHERE rp = $rp AND vig_rp = '$vigencia' AND tipo_mov = 1 AND estado = 'S'";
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

        public function getConsecKardex($tipo_mov) {
            $sql = "SELECT IFNULL(MAX(consecutivo), 0) + 1 AS consecutivo FROM alm_registro_no_contable WHERE tipo_mov = $tipo_mov";
            return $this->select($sql)["consecutivo"];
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

            $sql_funcion = "SELECT id FROM alm_funciones WHERE nombre = 'Entrada No Contable'";
            $funcion = $this->select($sql_funcion);

            insertAuditoria("alm_auditoria","alm_funciones_id",$funcion["id"],"Crear",$id);
            return $id;
        }

        public function saveRegistroNoContableDet($id, $formulario) {
            $inserciones_exitosas = 0;
            $sql = "INSERT INTO alm_registro_no_contable_det (registro_id, cod_articulo, bodega, marca, modelo, serie, cantidad_entrada, valor_unitario, valor_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            foreach ($formulario as $form) {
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
                
                if ($this->insert($sql, $data)) {
                    $inserciones_exitosas++;
                }
            }

            if ($inserciones_exitosas === count($formulario)) {
                return true;
            } else {
                $sql_cab = "DELETE FROM alm_registro_no_contable WHERE id = $id";
                $sql_det = "DELETE FROM alm_registro_no_contable_det WHERE registro_id = $id";
                $this->delete($sql_cab);
                $this->delete($sql_det);
                return false;
            }
        }

        public function getDataView($id) {
            $sql_cab = "SELECT alm.consecutivo, alm.fecha, alm.rp, alm.vig_rp, alm.valor_total, alm.observaciones, alm.estado, rp.detalle as objeto, alm.id
            FROM alm_registro_no_contable AS alm
            LEFT JOIN ccpetrp AS rp ON rp.vigencia = alm.vig_rp AND rp.consvigencia = alm.rp
            WHERE alm.id = $id";
            $row_cab = $this->select($sql_cab);

            $vigencia = date('Y', strtotime($row_cab["fecha"])); 

            $sql_objeto = "SELECT idcdp FROM ccpetrp WHERE vigencia = $vigencia AND consvigencia = $row_cab[rp]";
            $row_objeto = $this->select($sql_objeto);

            $sql_contrato = "SELECT secop_url FROM ccp_registro_contrato WHERE vigencia = $vigencia AND cdp = $row_objeto[idcdp] AND estado != 'N'";
            $row_contrato = $this->select($sql_contrato);

            $row_cab["objeto"] = ucfirst(mb_strtolower($row_cab["objeto"], 'UTF-8'));
            $row_cab["url_secop"] = $row_contrato["secop_url"];

            $sql_det = "SELECT det.cod_articulo, det.marca, det.modelo, det.serie, det.cantidad_entrada, det.valor_unitario, det.valor_total,
            art.nombre AS nombre_articulo, art_det.unidad, bod.nombre AS nombre_bodega
            FROM alm_registro_no_contable_det AS det
            INNER JOIN almarticulos AS art ON CONCAT(grupoinven, codigo) = det.cod_articulo
            INNER JOIN almarticulos_det AS art_det ON art_det.articulo = det.cod_articulo
            INNER JOIN almbodegas AS bod ON bod.id_cc = det.bodega
            WHERE det.registro_id = $id";
            $row_det = $this->select_all($sql_det);
            foreach ($row_det as $key => $det) {    
                $det[$key]["nombre_articulo"] = ucfirst(mb_strtolower($det["nombre_articulo"], 'UTF-8'));
            }

            $sql_consecs = "SELECT id FROM alm_registro_no_contable WHERE tipo_mov = 1";
            $row_consecs = $this->select_all($sql_consecs);
            return array("data_cab"=>$row_cab, "data_det" => $row_det, "consecs" => $row_consecs);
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
                $search = "AND (alm.consecutivo = '$txt_search' OR alm.rp = '$txt_search' OR alm.observaciones LIKE '%$txt_search%')";
            }

            $sql_cab = "SELECT alm.consecutivo, alm.fecha, alm.rp, alm.vig_rp, alm.valor_total, alm.observaciones, alm.estado, rp.detalle as objeto, alm.id
            FROM alm_registro_no_contable AS alm
            LEFT JOIN ccpetrp AS rp ON rp.vigencia = alm.vig_rp AND rp.consvigencia = alm.rp
            WHERE alm.tipo_mov = 1 $fecha $search
            ORDER BY alm.id DESC $limit";
            $row_cab = $this->select_all($sql_cab);

            foreach ($row_cab as $key => $cab) {
                $row_cab[$key]["objeto"] = ucfirst(mb_strtolower($cab["objeto"], 'UTF-8'));
            }
            
            $sql_total = "SELECT COUNT(*) AS total_row
            FROM alm_registro_no_contable AS alm
            LEFT JOIN ccpetrp AS rp ON rp.vigencia = alm.vig_rp AND rp.consvigencia = alm.rp
            WHERE alm.tipo_mov = 1 $fecha $search";
            $total_registros = $this->select($sql_total)["total_row"];
            $totalPages = intval($total_registros > 0 ? ceil($total_registros/$limite_pagina) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            return array("data"=>$row_cab,"total"=>$totalPages);
        }

        public function validaAnular($id) {
            $sql_det = "SELECT cod_articulo FROM alm_registro_no_contable_det WHERE registro_id = $id";
            $row_det = $this->select_all($sql_det);
            foreach ($row_det as $key => $det) {
                $sql_total = "SELECT SUM(det.cantidad_entrada) AS total_entrada, SUM(det.cantidad_salida) AS total_salida 
                FROM alm_registro_no_contable_det AS det
                JOIN alm_registro_no_contable AS cab
                ON det.registro_id = cab.id
                WHERE det.registro_id != $id AND det.cod_articulo = '$det[cod_articulo]' AND cab.estado = 'S'";
                $row_total = $this->select($sql_total);

                $total_saldo = $row_total["total_entrada"] - $row_total["total_salida"];
                if ($total_saldo < 0) {
                    return false;
                }
            }

            return true;
        }

        public function anularRegistroNoContable($id) {
            $sql = "UPDATE alm_registro_no_contable SET estado = ? WHERE id = $id";
            $this->update($sql, ["N"]);

            $sql_funcion = "SELECT id FROM alm_funciones WHERE nombre = 'Entrada No Contable'";
            $funcion = $this->select($sql_funcion);

            insertAuditoria("alm_auditoria","alm_funciones_id",$funcion["id"],"Anular",$id);

            return true;
        }

        public function getArticulosRegistroContrato($vigencia, $codigoCdp, $codigoRp) {
            $codigoCdp = (int)$codigoCdp;
            $codigoRp = (int)$codigoRp;

            $sql = "
                SELECT
                    codigo,
                    ingresa_almacen
                FROM    
                    ccp_registro_contrato
                WHERE
                    vigencia = '$vigencia'
                    AND cdp = $codigoCdp
            ";

            $result = $this->select($sql);

            if (!$result || $result['ingresa_almacen'] !== 'S') {
                return false;
            }

            $codigoRegistroContrato = (int)$result['codigo'];

            $sql = "
                SELECT
                    cod_articulo,
                    descripcion,
                    unidad,
                    cantidad,
                    valor_unitario,
                    valor_total
                FROM
                    ccp_registro_contrato_det
                WHERE
                    codigo = $codigoRegistroContrato
            ";

            $rows = $this->select_all($sql);

            if (empty($rows)) {
                return [];
            }

            $articulos = [];

            $sqlArticulosIngresados = "
                SELECT
                    det.cod_articulo,
                    SUM(det.cantidad_entrada) AS cantidad_entrada
                FROM
                    alm_registro_no_contable cab
                JOIN
                    alm_registro_no_contable_det det
                    ON cab.id = det.registro_id
                WHERE
                    cab.tipo_mov = 1
                    AND cab.rp = $codigoRp
                    AND cab.vig_rp = $vigencia
                    AND cab.estado = 'S'
                GROUP BY
                    det.cod_articulo
            ";
            $rowArticulosIngresados = $this->select_all($sqlArticulosIngresados);

            $cantidadesIngresadas = [];
            foreach ($rowArticulosIngresados as $articuloIngresado) {
                $cantidadesIngresadas[$articuloIngresado['cod_articulo']] = (float)$articuloIngresado['cantidad_entrada'];
            }

            foreach ($rows as $item) {
                $cantidadIngresada = $cantidadesIngresadas[$item['cod_articulo']] ?? 0;
                $cantidadPendiente = (float)$item['cantidad'] - $cantidadIngresada;

                if ($cantidadPendiente <= 0) {
                    continue;
                }

                $nombre = ucfirst(mb_strtolower($item['descripcion'], 'UTF-8'));

                $articulos[] = [
                    "codigo"        => $item['cod_articulo'],
                    "nombre"        => $nombre,
                    "unidad"        => $item['unidad'],
                    "marca"         => "",
                    "modelo"        => "",
                    "serie"         => "",
                    "codigoBodega"  => "01",
                    "nombreBodega"  => "BODEGA GENERAL",
                    "cantidad"      => $cantidadPendiente,
                    "valorUnitario" => $item['valor_unitario'],
                    "valorSubTotal" => $cantidadPendiente * (float)$item['valor_unitario']
                ];
            }

            return $articulos;
        }
    }
?>
