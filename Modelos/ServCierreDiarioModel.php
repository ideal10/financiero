<?php
    class ServCierreDiarioModel extends Mysql {
        public function __construct(){
            parent::__construct();
        }

        private function getNumBanco($cuenta) {
            $sql = "SELECT ncuentaban AS num_cuenta_banco FROM tesobancosctas WHERE cuenta = '$cuenta'";
            $row = $this->select($sql);
            return $row["num_cuenta_banco"];
        }

        public function getRecaudos($fecha) {
            $sql = "SELECT 
                codigo_recaudo AS consecutivo, 
                valor_pago, 
                medio_pago, 
                numero_cuenta, 
                cod_usuario,
                numero_factura
                FROM srv_recaudo_factura 
                WHERE fecha_recaudo = '$fecha'
                AND estado != 'REVERSADO'";
            $row = $this->select_all($sql);

            foreach ($row as $key => $recaudo) {
                $row[$key]["tipo_recaudo"] = "Recaudo factura";
                $row[$key]["num_banco"] = $this->getNumBanco($recaudo["numero_cuenta"]);
            }

            return $row;
        }

        public function getAcuerdos($fecha) {
            $sql = "SELECT codigo_acuerdo AS consecutivo, 
                valor_abonado AS valor_pago, 
                medio_pago, 
                numero_cuenta, 
                cod_usuario,
                codigo_factura AS numero_factura
                FROM srv_acuerdo_cab 
                WHERE fecha_acuerdo = '$fecha'
                AND estado_acuerdo != 'Reversado'";
            $row = $this->select_all($sql);

            foreach ($row as $key => $recaudo) {
                $row[$key]["tipo_recaudo"] = "Acuerdo pago";
                $row[$key]["num_banco"] = $this->getNumBanco($recaudo["numero_cuenta"]);
            }

            return $row;
        }

        public function getTotal($fecha, $medio_pago) {
            $sql_recaudo = "SELECT SUM(valor_pago) AS total_recaudo FROM srv_recaudo_factura WHERE fecha_recaudo = '$fecha' AND medio_pago = '$medio_pago'";
            $row_recaudo = $this->select($sql_recaudo);

            $totalRecaudo = $row_recaudo["total_recaudo"];

            $sql_acuerdo = "SELECT SUM(valor_abonado) AS total_recaudo FROM srv_acuerdo_cab WHERE fecha_acuerdo = '$fecha' AND medio_pago = '$medio_pago'";
            $row_acuerdo = $this->select($sql_acuerdo);

            $totalAcuerdo = $row_acuerdo["total_recaudo"];

            $total = $totalRecaudo + $totalAcuerdo;

            return $total;
        }

        public function insertCierreDiario($params) {
            $sql = "INSERT INTO srv_cierre_diario (fecha_cierre, fecha, observaciones, conteo_billetes, conteo_monedas, conteo_consignaciones, total_conteo, total_caja, total_banco, total_recaudos) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $request = $this->insert($sql, $params);
            return $request;
        }

        public function getViewCierre($id) {
            $sql = "SELECT id, fecha_cierre, fecha, observaciones, conteo_billetes, conteo_monedas, conteo_consignaciones, total_conteo, total_caja, total_banco, total_recaudos FROM srv_cierre_diario WHERE id = $id";
            $row = $this->select($sql);
            return $row;
        }

        public function getAllCierres($params) {
            $limit = $searchCodigo = $searchFecha = $inicio = "";
            $limitePagina = $params["limitePagina"];
            $paginaActual = $params["paginaActual"];

            $inicio = ($paginaActual - 1) * $limitePagina;

            if ($limitePagina != "") {
                $limit = "LIMIT $inicio, $limitePagina";
            }

            if ($params["fechaIni"] != "" && $params["fechaFin"] != "") {
                $searchFecha = " AND fecha BETWEEN '$params[fechaIni]' AND '$params[fechaFin]' ";
            }

            if ($params["id"] != "") {
                $searchCodigo = " AND id = $params[id] ";
            }

            $sql = "SELECT id, fecha, fecha_cierre, observaciones, total_recaudos 
            FROM srv_cierre_diario 
            WHERE id > 0 $searchFecha $searchCodigo
            ORDER BY id DESC $limit";
            $row = $this->select_all($sql);

            $sql_total = "SELECT COUNT(*) AS total FROM srv_cierre_diario ORDER BY id DESC";
            $total_registros = $this->select($sql_total)["total"];
            $totalPages = intval($total_registros > 0 && (float) $limitePagina != 0 ? ceil($total_registros/$limitePagina) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            return ["data"=>$row,"total"=>$totalPages, "total_row" => $total_registros];
        }
    }
?>