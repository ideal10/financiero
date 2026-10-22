<?php
    class IngresoCompraModel extends Mysql {
        function __construct(){
            parent::__construct();
        }

        public function getBodegas() {
            $sql = "SELECT id, nombre, cc_id FROM alm_bodega ORDER BY id ASC";
            $row = $this->select_all($sql);
            return $row;
        }

        public function searchRp($params) {
            $limit = $searchRp = $searchTercero = "";

            $inicio = ($params["paginaActual"] - 1) * $params["limitePagina"];

            if ($params["limitePagina"] != "") {
                $limit = "LIMIT $inicio, $params[limitePagina]";
            }

            if (!empty($params["searchRp"])) {
                $valorRp = $params["searchRp"];
                $searchRp = " AND dc.consvigencia = $valorRp ";
            }

            if (!empty($params["searchTercero"])) {
                $valorTercero = $params["searchTercero"];
                $searchTercero = " AND CONCAT(' ', t.nombre1, ' ', t.nombre2, ' ', t.apellido1, ' ', t.apellido2, ' ', t.razonsocial, ' ', t.cedulanit) LIKE '%$valorTercero%' ";
            }

            $sql = "SELECT dc.id, dc.consvigencia, 
            dc.fecha, dc.tercero, 
            dc.valor, dc.detalle, 
            IF(TRIM(t.razonsocial) = '' OR t.razonsocial IS NULL, 
                CONCAT(t.nombre1, ' ', t.nombre2, ' ', t.apellido1, ' ', t.apellido2), 
                t.razonsocial
            ) AS nombre_tercero
            FROM ccpetdc AS dc
            LEFT JOIN terceros AS t ON t.cedulanit = dc.tercero
            INNER JOIN ccpetdc_detalle AS d ON d.consvigencia = dc.id AND d.destino_compra = '01'
            WHERE dc.vigencia = '$params[vigRp]' AND dc.tipo_mov = '201' $searchRp $searchTercero
            GROUP BY dc.consvigencia ORDER BY dc.consvigencia ASC $limit";
            $row = $this->select_all($sql);

            $sql_total = "SELECT COUNT(*) AS total_row
            FROM ccpetdc AS dc
            LEFT JOIN terceros AS t ON t.cedulanit = dc.tercero
            INNER JOIN ccpetdc_detalle AS d ON d.consvigencia = dc.id AND d.destino_compra = '01'
            WHERE dc.vigencia = '$params[vigRp]' AND dc.tipo_mov = '201' $searchRp $searchTercero
            GROUP BY dc.consvigencia ORDER BY dc.consvigencia ASC";
            $row_total = $this->select_all($sql_total);
            $totalRegistros = count(is_array($row_total ?? null) ? $row_total : []);

            $totalPaginas = intval($totalRegistros > 0 ? ceil($totalRegistros/$params["limitePagina"]) : 0);
            $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

            return array("data"=>$row,"total"=>$totalPaginas);
        }

        public function getArea($vig, $rp) {
            $sql = "SELECT rp_det.area AS cod_area, area.nombrearea AS nombre_area
            FROM ccpetrp_detalle AS rp_det
            INNER JOIN planacareas AS area ON area.codarea = rp_det.area
            WHERE rp_det.vigencia = '$vig' AND rp_det.consvigencia = $rp
            LIMIT 1";
            $row = $this->select($sql);
            return $row;
        }

        public function getSaldoRp($vig, $rp, $idDestinoCompra) {
            $sql_dc = "SELECT SUM(valor) AS valor_rp FROM ccpetdc_detalle WHERE vigencia = '$vig' AND consvigencia = '$idDestinoCompra' AND destino_compra = '01'";
            $row_dc = $this->select($sql_dc);

            $sql_entrada = "SELECT COALESCE(SUM(valor_total),0) AS valor_entrada FROM alm_kardex WHERE tipo_mov LIKE '1%' AND vigencia_rp = '$vig' AND rp = '$rp'";
            $row_entrada = $this->select($sql_entrada);

            $sql_rev = "SELECT COALESCE(SUM(valor_total),0) AS valor_rev FROM alm_kardex WHERE tipo_mov LIKE '3%' AND vigencia_rp = '$vig' AND rp = '$rp'";
            $row_rev = $this->select($sql_rev);

            $saldo = $row_dc["valor_rp"] - $row_entrada["valor_entrada"] + $row_rev["valor_rev"];
            return $saldo;
        }

        public function searchArticulos($params) {
            $limit = $searchArticulo = "";

            $inicio = ($params["paginaActual"] - 1) * $params["limitePagina"];

            if ($params["limitePagina"] != "") {
                $limit = "LIMIT $inicio, $params[limitePagina]";
            }

            if (!empty($params["searchArticulo"])) {
                $valueArt = $params["searchArticulo"];
                $searchArticulo = "WHERE CONCAT(' ', articulo.cod_art, ' ', articulo.nombre) LIKE '%$valueArt%'";
            }

            $sql = "SELECT articulo.cod_art, articulo.nombre, unidad.nombre AS nombre_unidad
            FROM alm_articulo articulo
            LEFT JOIN alm_unidad unidad ON articulo.unidad_id = unidad.id
            $searchArticulo
            ORDER BY articulo.id DESC $limit";
            $row = $this->select_all($sql);
            
            $sql_total = "SELECT COUNT(*) AS total_row
            FROM alm_articulo articulo
            LEFT JOIN alm_unidad unidad ON articulo.unidad_id = unidad.id
            $searchArticulo";
            $totalRegistros = $this->select($sql_total)["total_row"];

            $totalPaginas = intval($totalRegistros > 0 ? ceil($totalRegistros/$params["limitePagina"]) : 0);
            $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

            return array("data"=>$row,"total"=>$totalPaginas);
        }

        public function selectArticulo($codArt) {
            $sql = "SELECT articulo.cod_art, articulo.nombre, unidad.nombre AS nombre_unidad
            FROM alm_articulo articulo
            LEFT JOIN alm_unidad unidad ON articulo.unidad_id = unidad.id
            WHERE articulo.cod_art = '$codArt'";
            $row = $this->select($sql);
            return $row;
        }

        public function getConsecKardex($tipo_mov) {
            $sql = "SELECT IFNULL(MAX(consecutivo), 0) + 1 AS consecutivo FROM alm_kardex WHERE tipo_mov = $tipo_mov";
            return $this->select($sql)["consecutivo"];
        }

        public function insertCabKardex($form) {
            $sql = "INSERT INTO alm_kardex (tipo_mov, consecutivo, fecha, vigencia_rp, rp, valor_total, observaciones, area, tercero, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $arrData = [
                $form["tipo_mov"], $form["consecutivo"], $form["fecha"], $form["vigencia_rp"], $form["rp"],
                $form["valor_total"], $form["observaciones"], $form["area"], $form["tercero"], $form["estado"]
            ];

            $request = $this->insert($sql, $arrData);
        
            return $request;
        }

        public function insertDetKardex($id, $items) {
            $sql = "INSERT INTO alm_kardex_det (kardex_id, cod_articulo, bodega_id, marca, modelo, serie, cantidad_entrada, valor_unitario_entrada, valor_total_entrada) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            foreach ($items as $item) {
                $data = [
                    $id,
                    $item["cod_articulo"],
                    $item["cod_bodega"],
                    $item["marca"],
                    $item["modelo"],
                    $item["serie"],
                    $item["cantidad"],
                    $item["valor_unitario"],
                    $item["valor_sub_total"] 
                ];

                $request = $this->insert($sql, $data);
                if ($request <= 0) {
                    throw new Exception("Error al insertar los items del kardex en el codigo de articulo $item[cod_articulo]");
                }
            }

            return true;
        }

        public function insertContKardex($id) {
            $sqlKardex = "SELECT tipo_mov, consecutivo, fecha, tercero, vigencia_rp, rp FROM alm_kardex WHERE id = $id";
            $rowKardex = $this->select($sqlKardex);

            // Validar que se encontró el kardex
            if (empty($rowKardex)) {
                throw new Exception("No se encontró el registro de kardex con ID: $id");
            }
        
            $tipoMov = $rowKardex["tipo_mov"];
            $consecutivo = $rowKardex["consecutivo"];
            $fechaIngreso = $rowKardex["fecha"];
            $vigencia = date("Y", strtotime($fechaIngreso));
            $tercero = $rowKardex["tercero"];
            $vigenciaRp = $rowKardex["vigencia_rp"];
            $rp = $rowKardex["rp"];

            $sqlComprobante = "SELECT tipo_comp FROM alm_tipo_movimiento WHERE codigo = $tipoMov";
            $rowComprobante = $this->select($sqlComprobante);

            // Validar que se encontró el tipo de comprobante
            if (empty($rowComprobante)) {
                throw new Exception("No se encontró el tipo de comprobante para el movimiento: $tipoMov");
            }
            
            $tipoComprobante = $rowComprobante["tipo_comp"];

            $sqlContCab = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) VALUES (?, ?, ?, ?, ?)";
            $dataContCab= [$consecutivo, $tipoComprobante, "$fechaIngreso", "Ingreso por compra de bienes numero $consecutivo del rp $rp de la vigencia $vigencia", "1"];
            $requestContCab = $this->insert($sqlContCab, $dataContCab);

            // Validar inserción del cabecera del comprobante
            if ($requestContCab <= 0) {
                throw new Exception("Error al insertar el comprobante cabecera de contabilidad");
            }
            
            $sqlItems = "SELECT grupo.concepto_entrada, bodega.cc_id, kardex.cod_articulo, kardex.valor_total_entrada, kardex.cantidad_entrada, kardex.bodega_id
            FROM alm_kardex_det kardex 
            INNER JOIN alm_grupo grupo ON grupo.codigo = LEFT(kardex.cod_articulo, 4)
            INNER JOIN alm_bodega bodega ON bodega.id = kardex.bodega_id
            WHERE kardex_id = $id";
            $rowItems = $this->select_all($sqlItems);

            // Validar que hay items para procesar
            if (empty($rowItems)) {
                $this->eliminaCont($tipoComprobante, $consecutivo);
                throw new Exception("No se encontraron artículos para el kardex con ID: $id");
            }

            $sqlCredito = "SELECT cuenta_debito FROM ccpetdc_detalle WHERE vigencia = $vigenciaRp AND idrp = $rp AND destino_compra = '01' LIMIT 1";
            $rowCredito = $this->select($sqlCredito);

            // Validar que se encontró la cuenta de crédito
            if (empty($rowCredito)) {
                $this->eliminaCont($tipoComprobante, $consecutivo);
                throw new Exception("No se encontró la cuenta de crédito para el RP $rp de la vigencia $vigenciaRp");
            }

            $cuentaCredito = $rowCredito["cuenta_debito"];

            $sqlContDet = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia, numacti, cantarticulo, bodega_ubicacion) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            foreach ($rowItems as $item) {
                //Cuenta contable debito
                $sqlDebito = "SELECT cuenta FROM conceptoscontables_det WHERE codigo = $item[concepto_entrada] AND tipo = 'AE' AND cc = '$item[cc_id]' AND modulo = 5 ORDER BY fechainicial DESC";
                $rowDebito = $this->select($sqlDebito);
                // Validar que se encontró la cuenta de débito
                if (empty($rowDebito)) {
                    $this->eliminaCont($tipoComprobante, $consecutivo);
                    throw new Exception("No se encontró la cuenta de débito para el concepto $item[concepto_entrada]");
                }

                $cuentaDebito = $rowDebito["cuenta"];

                $dataContDetDebito = [
                    "$tipoComprobante $consecutivo",
                    "$cuentaDebito",
                    $tercero,
                    "$item[cc_id]",
                    "Ingreso del articulo $item[cod_articulo]",
                    $item["valor_total_entrada"],
                    0,
                    "1",
                    "$vigencia",
                    $item["cod_articulo"],
                    $item["cantidad_entrada"],
                    $item["bodega_id"]
                ];

                $dataContDetCredito = [
                    "$tipoComprobante $consecutivo",
                    "$cuentaCredito",
                    $tercero,
                    "$item[cc_id]",
                    "Ingreso del articulo $item[cod_articulo]",
                    0,
                    $item["valor_total_entrada"],
                    "1",
                    "$vigencia",
                    $item["cod_articulo"],
                    $item["cantidad_entrada"],
                    $item["bodega_id"]
                ];

                $requestDebito = $this->insert($sqlContDet, $dataContDetDebito);
                $requestCredito = $this->insert($sqlContDet, $dataContDetCredito);

                // Validar inserciones de débito y crédito
                if ($requestDebito <= 0 || $requestCredito <= 0) {
                    $this->eliminaCont($tipoComprobante, $consecutivo);
                    throw new Exception("Error al insertar los detalles del comprobante para el artículo $item[cod_articulo]");
                }
            }                

            return true;
        }

        public function eliminaKardex($id) {
            $sql_delete = "DELETE FROM alm_kardex_det WHERE kardex_id = $id";
            $this->delete($sql_delete);
            $sql_delete = "DELETE FROM alm_kardex WHERE id = $id";
            $this->delete($sql_delete);
        }

        public function eliminaCont($tipoComprobante, $consecutivo) {
            $sql_delete = "DELETE FROM comprobante_cab WHERE numerotipo = $consecutivo AND tipo_comp = $tipoComprobante";
            $this->delete($sql_delete);
            $sql_delete = "DELETE FROM comprobante_det WHERE numerotipo = $consecutivo AND tipo_comp = $tipoComprobante";
            $this->delete($sql_delete);
        }
    }
?>