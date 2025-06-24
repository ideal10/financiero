<?php
    class ReversaFacturaModel extends Mysql {
        function __construct(){
            parent::__construct();
        }

        public function getNovedades() {
            $sql = "SELECT codigo_observacion, descripcion, afecta_facturacion FROM srv_tipo_observacion WHERE estado = 'S' ORDER BY CAST(codigo_observacion AS UNSIGNED) ASC ";
            $row = $this->select_all($sql);
            return $row;
        }

        public function getFechaImpresion() {
            $sql = "SELECT fecha_impresion FROM srvcortes ORDER BY numero_corte DESC LIMIT 1";
            $row = $this->select($sql);
            return $row["fecha_impresion"];
        }

        public function getDatosUsuario($numeroFactura) {
            $sql = "SELECT detalle.estado_pago, cliente.cod_usuario, estrato.descripcion, detalle.id_corte, detalle.id_cliente
            FROM srvcortes_detalle detalle
            INNER JOIN srvclientes cliente ON detalle.id_cliente = cliente.id
            INNER JOIN srvestratos estrato ON cliente.id_estrato = estrato.id
            WHERE detalle.numero_facturacion = $numeroFactura";
            $data = $this->select($sql);
            
            $sqlLectura = "SELECT lectura_medidor, consumo FROM srvlectura WHERE corte = $data[id_corte] AND id_cliente = $data[id_cliente]";
            $rowLectura = $this->select($sqlLectura);

            $data['lectura_actual'] = $rowLectura['lectura_medidor'];
            $data['consumo_actual'] = $rowLectura['consumo'];

            $sqlLectura = "SELECT lectura_medidor FROM srvlectura WHERE corte = $data[id_corte] - 1 AND id_cliente = $data[id_cliente]";
            $rowLectura = $this->select($sqlLectura);

            $data['lectura_anterior'] = $rowLectura['lectura_medidor'];

            $sqlNovedad = "SELECT codigo_observacion FROM srv_asigna_novedades WHERE corte = $data[id_corte] AND id_cliente = $data[id_cliente]";
            $rowNovedad = $this->select($sqlNovedad);

            $data["codigo_novedad"] = $rowNovedad["codigo_observacion"];
            return $data;
        }

        public function getConceptosFactura($numeroFactura) {
            $sql = "SELECT servicio.nombre AS nombre_servcio, clase.nombre_clase, factura.cargo_f, SUM(factura.consumo_b + factura.consumo_c + factura.consumo_s) AS consumo, 
            factura.subsidio_cf, SUM(factura.subsidio_cf + factura.subsidio_cb + factura.subsidio_cc) AS subsidio_cs,
            SUM(factura.contribucion_cf + factura.contribucion_cb + factura.contribucion_cc + factura.contribucion_cs) AS contribucion,
            factura.acuerdo_pago, factura.venta_medidor AS otros_cobros, factura.deuda_anterior, factura.interes_mora
            FROM srvfacturas factura
            JOIN srvservicios servicio ON factura.id_servicio = servicio.id
            JOIN srvasignacion_servicio asigna_servicio ON factura.cliente = asigna_servicio.id_clientes AND factura.id_servicio = asigna_servicio.id_servicio
            JOIN srv_clases clase ON asigna_servicio.id_estrato = clase.id_clase
            WHERE factura.num_factura = $numeroFactura
            ORDER BY factura.id_servicio ASC";
            $row = $this->select_all($sql);

            if (!empty($row)) {
                return array("status" => true, "data" => $row);
            } else {
                return array("status" => false);
            }
        }
    }
?>