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

        /**
         * Writes the type 49 voucher of the refund through VoucherStore for
         * $strUsuario.
         *
         * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher is refused
         */
        public function insertDevolucionContabilidad($id, $form, string $strUsuario = "") {
            $sql_obligacion = "SELECT cuenta_deb, seccion_presupuestal FROM tesoordenpago_cuenta WHERE id_orden = $form[cod_obligacion] AND estado = 'S'";
            $row_obligacion = $this->select($sql_obligacion);

            $sql_centro_costo = "SELECT id_cc FROM centrocostos_seccionpresupuestal WHERE id_sp  = '$row_obligacion[seccion_presupuestal]'";
            $row_centro_costo = $this->select($sql_centro_costo);

            $cc = (string) $row_centro_costo["id_cc"];
            $cuenta_credito = (string) $row_obligacion["cuenta_deb"];

            $con = \App\Database::mysqli();
            (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->create(
                $this->tipoComprobante,
                (int) $id,
                $form["fecha"],
                $form["detalle"],
                [
                    \Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $form["cuenta_contable"], (string) $form["doc_tercero"], $cc, "Devolucion de comision", (float) $form["valor_devolucion"], 0.0),
                    \Modules\Contabilidad\Comprobante\ComprobanteLine::of($cuenta_credito, (string) $form["doc_tercero"], $cc, "Devolucion de comision", 0.0, (float) $form["valor_devolucion"]),
                ],
                \Modules\Contabilidad\Comprobante\CabeceraTotals::DebitCredit,
                \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
            );

            return 1;
        }

        /**
         * Deletes the type 49 voucher of the refund through VoucherStore for
         * $strUsuario.
         *
         * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher is refused
         */
        public function revertirDevolucionContabilidad($id, string $strUsuario = "") {
            $con = \App\Database::mysqli();
            (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->delete(
                new \Modules\Contabilidad\Comprobante\ComprobanteKey($this->tipoComprobante, (int) $id),
                \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
            );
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

        /**
         * Annuls the refund and its type 49 voucher (header and lines,
         * through VoucherStore, for $strUsuario).
         *
         * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher is refused
         */
        public function anulaDevolucion($id, string $strUsuario = "") {
            $sql_devolucion = "UPDATE teso_devolucion_comision SET estado = ? WHERE id = $id";
            
            $this->update($sql_devolucion, ["N"]);

            $con = \App\Database::mysqli();
            $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey($this->tipoComprobante, (int) $id);
            if((new \Modules\Contabilidad\Comprobante\ComprobanteReader($con))->activeHeaderExists($voucherKey)){
                (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->annul(
                    $voucherKey,
                    \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
                );
            }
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