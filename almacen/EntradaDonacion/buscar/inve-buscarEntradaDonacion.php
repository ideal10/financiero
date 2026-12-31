<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $out = ['error' => false];

    class buscarEntradaCompra extends Mysql {
        public function searchData() {
            $limitePagina = $_POST["limite_pagina"];
            $paginaActual = $_POST["pagina_actual"];
            $txtSearch = $_POST["txt_search"];
            $fechaIni = $_POST["fecha_ini"];
            $fechaFin = $_POST["fecha_fin"];
            $searchCampo = $searchFecha = "";
            
            $inicio = ($paginaActual - 1) * $limitePagina;
            if ($limitePagina != "") {
                $limit = "LIMIT $inicio, $limitePagina";
            }

            if ($txtSearch != "") {
                $searchCampo = " AND (consec LIKE '%$txtSearch%' OR nombre LIKE '%$txtSearch%')";
            }

            if ($fechaIni != "" && $fechaFin != "") {
                $searchFecha = " AND fecha BETWEEN '$fechaIni' AND '$fechaFin'";
            }

            $sql = "SELECT codigo AS id,
            consec AS codigo, 
            fecha,
            nombre,
            valortotal,
            estado
            FROM almginventario
            WHERE tipomov = 1 AND tiporeg = 07
            $searchCampo $searchFecha
            ORDER BY consec DESC $limit";
            $row = $this->select_all($sql);

            $sql_total = "SELECT 
            COUNT(*) AS total_row
            FROM almginventario
            WHERE tipomov = 1 AND tiporeg = 07
            $searchCampo $searchFecha
            ORDER BY consec DESC";
            $row_total = $this->select($sql_total);
            $totalRegistros = $row_total['total_row'];

            $totalPaginas = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
            $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;

            $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
                $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
            }
            $limitePagina = min($paginaInicial + CANT_BTNS, $totalPaginas+1);

            $arrResponse = [
                "data" => $row,
                "start_page"=>$paginaInicial,"limit_page"=>$limitePagina,"total_pages"=>$totalPaginas,
                "fecha_bloqueo" => getFechaBlock($_SESSION['cedulausu'])
            ];

            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }

        public function anularEntradaCompra() {
            $codigo = $_POST['codigo'];
            $valorTotal = 0;
            $sqlArticulos = "SELECT * FROM almginventario_det WHERE tipomov = 1 AND tiporeg = 07 AND codigo = $codigo";
            $rowArticulos = $this->select_all($sqlArticulos);
            foreach ($rowArticulos as $articulo) {
                $saldo = $this->saldoArticulo($articulo['codart']) - $articulo['cantidad_entrada'];
                
                if ($saldo < 0) {
                    $arrResponse = ["status" => false, "msg" => "Esta entrada por donación no puede anularse debido a los saldos de los articulos"];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                    return;
                }

                $valorTotal += $articulo['valortotal'];
            }

            $sqlCodMov = "SELECT codmov FROM almginventario WHERE tipomov = 1 AND tiporeg = 07 AND consec = $codigo";
            $codMov = $this->select($sqlCodMov)['codmov'];

            $this->beginTransaction();
            $sqlAnulaKardex = "UPDATE almginventario SET estado = ? WHERE tipomov = 1 AND tiporeg = 07 AND consec = $codigo";
            $requestKardex = $this->update($sqlAnulaKardex, ['N']);
            $sqlActoAdministrativo = "UPDATE almactoajusteent SET valorsaldo = ? WHERE tipo_mov = 107 AND consecutivo = $codMov";
            $requestActoAdministrativo = $this->update($sqlActoAdministrativo, [$valorTotal]);

            if ($requestKardex > 0 && $requestActoAdministrativo) {
                /* The voucher (type 51) is annulled through VoucherStore, header and lines, in the same transaction as the entry. */
                $resultadoComprobante = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(new \Modules\Contabilidad\Comprobante\ComprobanteKey(51, (int) $codigo), \App\Database::mysqli(), (string) $_SESSION['cedulausu']);
                if ($resultadoComprobante['status']) {
                    $this->commit();
                    $arrResponse = ["status" => true];
                } else {
                    $this->rollBack();
                    $arrResponse = ["status" => false, "msg" => $resultadoComprobante['msg']];
                }
            } else {
                $this->rollBack();
                $arrResponse = ["status" => false, "msg" => "Error en anular entrada por donación"];
            }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);

        }

        public function saldoArticulo($codArticulo) {
            $sql = "SELECT 
            SUM(det.cantidad_entrada) AS total_entrada, 
            SUM(det.cantidad_salida) AS total_salida
            FROM almginventario_det det
            INNER JOIN almginventario cab ON cab.consec = det.codigo AND cab.tipomov = det.tipomov AND cab.tiporeg = det.tiporeg
            WHERE det.codart = $codArticulo
            AND cab.estado = 'S'";
            $row = $this->select($sql);

            $saldo = $row['total_entrada'] - $row['total_salida'];
            return $saldo;
        }
    }

    if($_POST){
        $obj = new buscarEntradaCompra();
        if($_POST['action'] == "searchData"){
            $obj->searchData();
        } else if ($_POST['action'] == 'anulaEntrada') {
            \Modules\Almacen\Inventario\Corte::detenerEscritura();
            $obj->anularEntradaCompra();
        }
    }

    header("Content-type: application/json");
    die();