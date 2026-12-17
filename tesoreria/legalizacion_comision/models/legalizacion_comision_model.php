<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    require_once '../../../funciones.inc';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    // ini_set('display_errors', '1');
    // ini_set('display_startup_errors', '1');
    // error_reporting(E_ERROR);
    class legalizacionModel extends Mysql {
        public $modulo = 4;
        public $tipo = 'LE';
        public $tipoComprobante = 48;
        private $cedula;
        private $vigencia;

        public function __construct(){
            parent::__construct();
            $this->cedula = $_SESSION["cedulausu"];
            $this->vigencia = getVigenciaUsuario($this->cedula);
        }

        /* Read data */
        public function get_obligaciones() {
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
            LEFT JOIN teso_legalizacion AS l ON orden.id_orden = l.cod_obligacion AND l.estado != 'N'
            INNER JOIN tesoordenpago_comision AS tc ON tc.orden_id = orden.id_orden AND tc.comision = 'S'
            WHERE orden.tipo_mov = '201'
            AND orden.estado != 'R'
            AND l.cod_obligacion IS NULL";   
            $data = $this->select_all($sql);

            foreach ($data as $key => $value) {
                $sqlr = "SELECT valor_devolucion FROM teso_devolucion_comision WHERE cod_obligacion = $value[id_orden]";
                $row = $this->select($sqlr);
                $data[$key]["valor"] = $data[$key]["valor"] - $row["valor_devolucion"];
            }
            return $data;
        }

        public function get_conceptos_contables() {
            $sql = "SELECT codigo, nombre FROM conceptoscontables WHERE modulo = $this->modulo AND tipo = '$this->tipo' ORDER BY CAST(codigo AS INT)";
            $data = $this->select_all($sql);
            return $data;
        }   

        public function get_cuenta_contable($codigo) {
            $sql = "SELECT cuenta FROM conceptoscontables_det WHERE codigo = '$codigo' AND modulo = $this->modulo AND tipo = '$this->tipo'";
            $data = $this->select($sql);
            return $data["cuenta"];
        }

        public function get_data_legalizacion() {
            $sql = "SELECT l.id, l.consecutivo, l.fecha, l.cod_obligacion, l.valor_obligacion, l.valor_legalizacion, l.detalle, l.estado, orden.tercero
            FROM teso_legalizacion AS l
            INNER JOIN tesoordenpago AS orden
            ON l.cod_obligacion = orden.id_orden AND orden.tipo_mov = '201'
            ORDER BY l.consecutivo DESC";
            $data = $this->select_all($sql);
            foreach ($data as $key => $value) {
                $data[$key]["nomTercero"] = getNombreTercero($value["tercero"]);
            }
            return $data;
        }

        public function get_data_visualizar($consecutivo) {
            $sql = "SELECT l.consecutivo, l.fecha, l.cod_obligacion, orden.conceptorden AS objeto, l.valor_obligacion, l.valor_legalizacion, orden.tercero, l.detalle, l.estado
            FROM teso_legalizacion AS l
            INNER JOIN tesoordenpago AS orden
            ON l.cod_obligacion = orden.id_orden
            WHERE l.consecutivo = $consecutivo";
            $data = $this->select($sql);
            $data["nomTercero"] = getNombreTercero($data["tercero"]);
            return $data;
        }

        public function get_data_visualizar_items($consecutivo) {
            $sql = "SELECT tercero AS documento, concepto AS codigo, cuenta_contable AS cuenta, valor FROM teso_legalizacion_det WHERE consec_legalizacion = $consecutivo";
            $data = $this->select_all($sql);
            foreach ($data as $key => $value) {
                $data[$key]["nombre"] = getNombreTercero($value["documento"]);
                $data[$key]["concepto"] = $this->get_name_concepto_contable($value["codigo"]);
            }
            return $data;
        }

        public function get_data_anexos(int $consecutivo) {
            $sql = "SELECT descripcion AS nombre_documento, anexo FROM teso_legalizacion_anexos WHERE consec_legalizacion = $consecutivo";
            $data = $this->select_all($sql);
            return $data;
        }

        private function get_name_concepto_contable($codigo) {
            $sql = "SELECT nombre FROM conceptoscontables WHERE modulo = $this->modulo AND tipo = '$this->tipo' AND codigo = '$codigo'";
            $data = $this->select($sql);
            return $data["nombre"];
        }

        /* Create data */
        public function insert_cab($form) {
            $consecutivo = searchConsec("teso_legalizacion", "consecutivo");
            // The legalization is kept only when its voucher is written (save_voucher()).
            $this->beginTransaction();
            $sql = "INSERT INTO teso_legalizacion (consecutivo, fecha, cod_obligacion, valor_obligacion, valor_legalizacion, detalle, estado) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $data = [$consecutivo, $form["fecha"], $form["codObligacion"], $form["valorObligacion"], $form["valorLegalizacion"], $form["detalle"], "S"];
            $id = $this->insert($sql, $data);
            if ($id > 0) {
                $this->insert_cont_cab($consecutivo, $form["fecha"], $form["detalle"]);
                return ["id" => $id, "consecutivo" => $consecutivo];
            } else {
                $this->rollBack();
                return false;
            }
        }

        public function insert_det($items, $consecutivo, $codRp, $vigencia, $beneficiario, $obligacion) {
            $sql = "INSERT INTO teso_legalizacion_det (consec_legalizacion, tercero, concepto, cuenta_contable, valor) VALUES (?, ?, ?, ?, ?)";
            foreach ($items as $item) {
                $data = [$consecutivo, $item["documento"], $item["codigo"], $item["cuenta"], $item["valor"]];
                $id = $this->insert($sql, $data);
                if ($id > 0) {
                    $this->insert_cont_det($item["documento"], $item["cuenta"], $item["concepto"], $item["valor"], $consecutivo, $codRp, $vigencia, $beneficiario, $obligacion);
                }
            }
        }

        /**
         * Writes the legalization's voucher through the store for the user
         * and commits the legalization with it, or rolls the legalization
         * back when the voucher is refused.
         *
         * @return array{status: bool, msg: string}
         */
        public function save_voucher(int $consecutivo, string $userDocument): array {
            $key = new \Modules\Contabilidad\Comprobante\ComprobanteKey($this->tipoComprobante, $consecutivo);
            $result = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveForUser($key, \App\Database::mysqli(), $userDocument);
            if ($result["status"]) {
                $this->commit();
                $this->create_auditoria("Crear", $consecutivo);
            } else {
                $this->rollBack();
            }
            return $result;
        }

        public function insertAnexos(int $consecutivo, string $nombreDocumento, string $ruta)
        {   
            $sqlLegalizacionAnexos = "INSERT INTO teso_legalizacion_anexos (consec_legalizacion, descripcion, anexo) VALUES (?,?,?)";
            $this->insert($sqlLegalizacionAnexos, [
                $consecutivo,
                "$nombreDocumento",
                "$ruta"
            ]);
        }

        private function insert_cont_cab($consecutivo, $fecha, $detalle) {
            \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open(
                new \Modules\Contabilidad\Comprobante\ComprobanteKey($this->tipoComprobante, (int) $consecutivo),
                (string) $fecha,
                (string) $detalle
            );
        }

        private function insert_cont_det($tercero, $cuenta, $concepto, $valor, $consecutivo, $rp, $vigencia, $docBeneficiario, $obligacion) {
            $sqlrObligacion = "SELECT cuenta_deb, seccion_presupuestal FROM tesoordenpago_cuenta WHERE id_orden = $obligacion and estado = 'S'";
            //$sql_radicar_destino = "SELECT cuenta_debito, seccion_presupuestal FROM ccpetdc_detalle WHERE idrp = $rp AND vigencia = $vigencia";

            $row_radicar_destino = $this->select($sqlrObligacion);
            $cuentaCred = $row_radicar_destino["cuenta_deb"];

            $intSeccionPresupuestal = intval($row_radicar_destino["seccion_presupuestal"]);

            $sql_centro_costo = "SELECT id_cc FROM centrocostos_seccionpresupuestal WHERE (id_sp  = '$row_radicar_destino[seccion_presupuestal]' OR id_sp = '$intSeccionPresupuestal')";
            $row_centro_costo = $this->select($sql_centro_costo);
            $cc = $row_centro_costo["id_cc"];

            $draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get(new \Modules\Contabilidad\Comprobante\ComprobanteKey($this->tipoComprobante, (int) $consecutivo));
            $detail = "Legalizacion comision por concepto $concepto";
            //Debito
            $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuenta, (string) $tercero, (string) $cc, $detail, (float) $valor, 0.0));
            // Credito
            $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaCred, (string) $docBeneficiario, (string) $cc, $detail, 0.0, (float) $valor));
        }

        private function create_auditoria(string $accion, int $consecutivo) {
            $sql_funcion = "SELECT id FROM teso_funciones WHERE nombre = 'Legalizacion Comision'";
            $funcion = $this->select($sql_funcion);

            insertAuditoria("teso_auditoria","teso_funciones_id",$funcion["id"],$accion,$consecutivo);
        }
        /* Update data */
        /**
         * Changes the legalization's status; annulling it ("N") annuls its
         * voucher (header and lines) through the store, and the
         * legalization stays as it was when the store refuses.
         *
         * @return array{status: bool, msg: string}
         */
        public function update_status($consecutivo, $status, string $userDocument): array {
            $this->beginTransaction();
            $sql = "UPDATE teso_legalizacion SET estado = ? WHERE consecutivo = $consecutivo";
            $request = $this->update($sql, ["$status"]);

            if ($status == "N") {
                $result = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(
                    new \Modules\Contabilidad\Comprobante\ComprobanteKey($this->tipoComprobante, (int) $consecutivo),
                    \App\Database::mysqli(),
                    $userDocument
                );
                if (!$result["status"]) {
                    $this->rollBack();
                    return $result;
                }
            }
            $this->commit();

            $this->create_auditoria("Anular", $consecutivo);

            return ["status" => (bool) $request, "msg" => ""];
        }

        /* Delate data */
       
    }
?>