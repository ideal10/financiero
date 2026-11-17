<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    require_once '../../funciones.inc';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class DevolucionComisionModel extends Mysql {
        public $tipoComprobante = 49;
        private $cedula;
        private $vigencia;

        public function __construct(){
            parent::__construct();
            $this->cedula = $_SESSION["cedulausu"];
            $this->vigencia = getVigenciaUsuario($this->cedula);
        }

        public function getAllObligaciones() {
            $sql = "SELECT orden.id_orden, 
            orden.tercero, 
            orden.conceptorden, 
            orden.valorpagar - orden.valorretenciones AS valor,
            orden.vigencia,
            orden.id_rp,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre
            FROM tesoordenpago AS orden
            INNER JOIN terceros AS t
            ON orden.tercero = t.cedulanit
            LEFT JOIN teso_devolucion_comision AS d ON orden.id_orden = d.cod_obligacion AND d.estado != 'N'
            WHERE orden.tipo_mov = '201'
            AND orden.estado != 'R'
            AND d.cod_obligacion IS NULL";   
            $data = $this->select_all($sql);
            return $data;
        }

        public function insertDevolucionTesoreria($form) {
            $sql = "INSERT INTO teso_devolucion_comision (fecha, cod_obligacion, valor_obligacion, valor_devolucion, cuenta_bancaria, cuenta_contable, detalle, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $data = [$form["fecha"], $form["cod_obligacion"], $form["valor_obligacion"], $form["valor_devolucion"], $form["cuenta_bancaria"], $form["cuenta_contable"], $form["detalle"], "S"];

            $id = $this->insert($sql, $data);

            return $id;
        }

        public function revertirDevolucionTesoreria($id) {
            $sql = "DELETE FROM teso_devolucion_comision WHERE id = $id";
            $this->delete($sql);
        }

        public function insertDevolucionContabilidad($id, $form) {
            $sql_obligacion = "SELECT cuenta_deb, seccion_presupuestal FROM tesoordenpago_cuenta WHERE id_orden = $form[cod_obligacion] AND estado = 'S'";
            $row_obligacion = $this->select($sql_obligacion);

            $sql_centro_costo = "SELECT id_cc FROM centrocostos_seccionpresupuestal WHERE id_sp  = '$row_obligacion[seccion_presupuestal]'";
            $row_centro_costo = $this->select($sql_centro_costo);

            $cc = (string) $row_centro_costo["id_cc"];
            $cuenta_credito = (string) $row_obligacion["cuenta_deb"];

            // Preparar consulta SQL
            $sql_cab = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) VALUES (?, ?, ?, ?, ?)";   
            $sql_det = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            // Preparador datos de cabecera
            $data_cab = [$id, $this->tipoComprobante, $form["fecha"], $form["detalle"], "1"];

            // Preparador datos de detalle
            $data_debito = ["$this->tipoComprobante $id", $form["cuenta_contable"], $form["doc_tercero"], $cc, "Devolucion de comision", $form["valor_devolucion"], 0, "S", "$this->vigencia"];
            $data_credito = ["$this->tipoComprobante $id", $cuenta_credito, $form["doc_tercero"], $cc, "Devolucion de comision", 0, $form["valor_devolucion"], "S", "$this->vigencia"];

            $request_cab = $this->insert($sql_cab, $data_cab);
            $request_deb = $this->insert($sql_det, $data_debito);
            $request_cred = $this->insert($sql_det, $data_credito);

            if ($request_cab <= 0 || $request_deb <= 0 || $request_cred <= 0) {
                return 0;
            } else {
                return 1;
            }
        }

        public function revertirDevolucionContabilidad($id) {
            $sql_cab = "DELETE FROM comprobante_cab WHERE numerotipo = $id AND tipo_comp = '$this->tipoComprobante'";
            $this->delete($sql_cab);
            $sql_det = "DELETE FROM comprobante_det WHERE id_comp = '$this->tipoComprobante $id'";
            $this->delete($sql_det);
        }

        public function insertDevolucionPresupuesto($id, $form) {

        }

        public function getAllDevoluciones($txt_search, $fecha_ini, $fecha_fin, $limite_pagina, $pagina_actual) {
            $limit = $inicio =  $search = $fecha = "";

            $inicio = ($pagina_actual - 1) * $limite_pagina;

            if ($limite_pagina != "") {
                $limit = "LIMIT $inicio, $limite_pagina";
            }

            if ($txt_search != "") {
                $search = "AND devolucion.id = $txt_search OR devolucion.cod_obligacion = $txt_search OR orden.tercero = '$txt_search' ";
            }

            if ($fecha_ini != "" && $fecha_fin) {
                $fecha = "AND devolucion.fecha BETWEEN '$fecha_ini' AND '$fecha_fin'";
            }

            $sql_devoluciones = "SELECT devolucion.id, devolucion.fecha, devolucion.cod_obligacion, orden.tercero, 
            devolucion.valor_obligacion, devolucion.valor_devolucion, devolucion.detalle, devolucion.estado
            FROM teso_devolucion_comision AS devolucion 
            INNER JOIN tesoordenpago AS orden ON devolucion.cod_obligacion = orden.id_orden
            WHERE devolucion.id != 0 $fecha $search ORDER BY devolucion.id DESC $limit";
            $row_devoluciones = $this->select_all($sql_devoluciones);

            foreach ($row_devoluciones as $key => $devolucion) {
                $row_devoluciones[$key]["nombre_tercero"] = getNombreTercero($devolucion["tercero"]);
            }

            $sql_total = "SELECT COUNT(*) AS total_row
            FROM teso_devolucion_comision AS devolucion 
            INNER JOIN tesoordenpago AS orden ON devolucion.cod_obligacion = orden.id_orden
            WHERE devolucion.id != 0 $fecha $search";
            $total = $this->select($sql_total)["total_row"];

            return ["data"=>$row_devoluciones,"total"=>$total];
        }

        public function anulaDevolucion($id) {
            $sql_devolucion = "UPDATE teso_devolucion_comision SET estado = ? WHERE id = $id";
            $sql_contabilidad = "UPDATE comprobante_cab SET estado = ? WHERE numerotipo = $id AND tipo_comp = '$this->tipoComprobante'";
            
            $this->update($sql_devolucion, ["N"]);
            $this->update($sql_contabilidad, ["0"]);
        }

        public function getDevolucionId($id) {
            $sql_devolucion = "SELECT devolucion.id, devolucion.fecha, devolucion.cod_obligacion, orden.tercero, 
            devolucion.valor_obligacion, devolucion.valor_devolucion, devolucion.detalle, devolucion.estado, orden.conceptorden AS objeto,
            devolucion.cuenta_bancaria
            FROM teso_devolucion_comision AS devolucion 
            INNER JOIN tesoordenpago AS orden ON devolucion.cod_obligacion = orden.id_orden
            WHERE devolucion.id = $id";
            $row_devolucion = $this->select($sql_devolucion);
            
            $row_devolucion["nombre_tercero"] = $row_devolucion["tercero"] . " - " . getNombreTercero($row_devolucion["tercero"]);
            $row_devolucion["valor_obligacion"] = "$" . number_format((float) ($row_devolucion["valor_obligacion"] ?? 0), 2);
            $row_devolucion["valor_devolucion"] = "$" . number_format((float) ($row_devolucion["valor_devolucion"] ?? 0), 2); 

            $sql_banco = "SELECT tercero FROM tesobancosctas WHERE ncuentaban = '$row_devolucion[cuenta_bancaria]'";
            $row_banco = $this->select($sql_banco);

            $row_devolucion["nombre_banco"] = getNombreTercero($row_banco["tercero"]);

            return $row_devolucion;
        }

        public function getAllIds() {
            $sql = "SELECT id FROM teso_devolucion_comision";
            $row = $this->select_all($sql);
            return $row;
        }

        public function create_auditoria(string $accion, int $consecutivo) {
            $sql_funcion = "SELECT id FROM teso_funciones WHERE nombre = 'Devolucion Comision'";
            $funcion = $this->select($sql_funcion);

            insertAuditoria("teso_auditoria","teso_funciones_id",$funcion["id"],$accion,$consecutivo);
        }
    }
?>