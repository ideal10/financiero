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

        public function getVersionTarifa(int $numPeriodo) {
            $sql = "SELECT version_tarifa FROM srvcortes WHERE numero_corte = $numPeriodo";
            $data = $this->select($sql);
            return $data["version_tarifa"];
        }

        public function getDatosUsuario($numeroFactura) {
            $sql = "SELECT detalle.estado_pago, cliente.cod_usuario, estrato.descripcion, detalle.id_corte, detalle.id_cliente, cliente.id_tercero
            FROM srvcortes_detalle detalle
            INNER JOIN srvclientes cliente ON detalle.id_cliente = cliente.id
            INNER JOIN srvestratos estrato ON cliente.id_estrato = estrato.id
            WHERE detalle.numero_facturacion = $numeroFactura";
            $data = $this->select($sql);

            $sqlTercero = "SELECT *,CASE WHEN razonsocial IS NULL OR razonsocial = ''
            THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
            ELSE razonsocial END AS nombre
            FROM terceros WHERE id_tercero = $data[id_tercero]";
            $rowTercero = $this->select($sqlTercero);
            
            $data['nombre_cliente'] = $rowTercero['nombre'];
            $data['documento_cliente'] = $rowTercero['cedulanit'];
            return $data;
        }

        public function getConceptosFactura(array $listadoFacturas, $numeroFactura) {
            $numeros = array_column($listadoFacturas, 'numero_facturacion');
            $facturas = '(' . implode(',', $numeros) . ')';

            $sql = "SELECT factura.id_servicio AS servicio_id, servicio.nombre AS nombre_servcio, clase.nombre_clase,
            ROUND(SUM(factura.cargo_f),2) AS cargo_fijo,
            ROUND(SUM(factura.consumo_b + factura.consumo_c + factura.consumo_s),2) AS consumo,
            ROUND(SUM(factura.subsidio_cf),2) AS subsidio_cargo_fijo,
            ROUND(SUM(factura.subsidio_cb + factura.subsidio_cc + factura.subsidio_cs),2) AS subsidio_consumo,
            ROUND(SUM(factura.contribucion_cf + factura.contribucion_cb + factura.contribucion_cc + factura.contribucion_cs),2) AS contribucion,
            ROUND(SUM(factura.acuerdo_pago),2) AS acuerdo_pago,
            ROUND(SUM(factura.venta_medidor),2) AS otros_cobros
            FROM srvfacturas factura
            JOIN srvservicios servicio ON factura.id_servicio = servicio.id
            JOIN srvasignacion_servicio asigna_servicio ON factura.cliente = asigna_servicio.id_clientes AND factura.id_servicio = asigna_servicio.id_servicio
            JOIN srv_clases clase ON asigna_servicio.id_estrato = clase.id_clase
            WHERE factura.num_factura IN $facturas
            GROUP BY factura.id_servicio
            ORDER BY factura.id_servicio ASC";
            $row = $this->select_all($sql);

            foreach ($row as $key => $value) {
                $sqlIntereses = "SELECT ROUND(interes_mora, 2) AS interes_mora FROM srvfacturas WHERE num_factura = $numeroFactura AND id_servicio = $value[servicio_id]";
                $rowIntereses = $this->select($sqlIntereses);
                $row[$key]['interes_mora'] = $rowIntereses['interes_mora'];
                $row[$key]['total_valor_servicio'] = $value['cargo_fijo'] + $value['consumo'] - $value['subsidio_cargo_fijo'] - $value['subsidio_consumo'] + $value['contribucion'] + $value['acuerdo_pago'] + $value['otros_cobros'] + $rowIntereses['interes_mora'];
            }
            
            if (!empty($row)) {
                return array("status" => true, "data" => $row);
            } else {
                return array("status" => false);
            }
        }

        public function getDataCliente($numeroFactura) {
            $sql = "SELECT id_cliente, id_corte FROM srvcortes_detalle WHERE numero_facturacion = $numeroFactura";
            $data = $this->select($sql);
            if (!empty($data)) {
                return array("status" => true, "data" => $data);
            } else {
                return array("status" => false);
            }
        }

        public function reversaFactura($numeroFactura) {
            $sql = "UPDATE srvcortes_detalle SET estado_pago = ? WHERE numero_facturacion = $numeroFactura";
            $request = $this->update($sql, ['R']);
            if (!empty($request) && $request > 0) {
                return array("status" => true);
            } else {
                return array("status" => false);
            }
        }

        public function insertNumFactura($clienteId, $corteId) {
            $sqlFactura = "SELECT MAX(num_factura) + 1 AS num_factura FROM srvfacturas";
            $nuevaFactura = $this->select($sqlFactura)["num_factura"];

            if (empty($nuevaFactura)) {
                throw new Exception("No se pudo generar un nuevo número de factura");
            }

            $sqlInsert = "INSERT INTO srvcortes_detalle (id_cliente, id_corte, numero_facturacion, estado_pago) VALUES (?, ?, ?, ?)";
            $request = $this->insert($sqlInsert, [$clienteId, $corteId, $nuevaFactura, 'S']);
            if (!empty($request) && $request > 0) {
                return array("status" => true, "num_factura" => $nuevaFactura);
            } else {
                return array("status" => false);
            }
        }

        public function insertDatosFactura($formData, $items) {
            $sqlFactura = "INSERT INTO srvfacturas (corte, cliente, cod_usuario, num_factura, nombre_suscriptor, documento, id_servicio, cargo_f, consumo_b, subsidio_cf, subsidio_cb, contribucion_cf, acuerdo_pago, venta_medidor, interes_mora, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $sqlDetalle = "INSERT INTO srvdetalle_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $corteId = $formData['corteId'];
            $clienteId = $formData['clienteId'];
            $codUsuario = $formData['codUsuario'];
            $numeroFactura = $formData['nuevoNumeroFactura'];
            $nombreCliente = $formData['nombreCliente'];
            $documentoCliente = $formData['documentoCliente'];
            $fecha = $formData['fechaReversion'];
            
            foreach ($items as $item) {
                $servicioId = $item['servicio_id'];
                $cargoFijo = $item['cargo_fijo'];
                $consumo = $item['consumo'];
                $subsidioCf = $item['subsidio_cargo_fijo'];
                $subsidioCs = $item['subsidio_consumo'];
                $contribucion = $item['contribucion'];
                $acuerdoPago = $item['acuerdo_pago'];
                $otrosCobros = $item['otros_cobros'];
                $interesMora = $item['interes_mora'];

                $dataFactura = [
                    $corteId,                // corte
                    $clienteId,              // cliente
                    "$codUsuario",           // cod_usuario
                    $numeroFactura,          // num_factura
                    "$nombreCliente",        // nombre_suscriptor
                    "$documentoCliente",     // documento
                    $servicioId,             // id_servicio
                    $cargoFijo,              // cargo_f
                    $consumo,                // consumo_b
                    $subsidioCf,             // subsidio_cf
                    $subsidioCs,             // subsidio_cb
                    $contribucion,           // contribuccion_cf
                    $acuerdoPago,            // acuerdo_pago
                    $otrosCobros,            // venta_medidor
                    $interesMora,            // interes_mora
                    "ACTIVO"                 // estado
                ];

                $dataFactura = [
                    "1","1","1","1","1","1","1","1","1","1","1","1","1","1","1","1"
                ];
                // dep($dataFactura);
                $requestFactura = $this->insert($sqlFactura, $dataFactura); 
                
                if (empty($requestFactura) || $requestFactura < 0) {
                    throw new Exception("Error al guardar en srvfacturas");
                }

                $detalles = [
                    [$corteId, $clienteId, $numeroFactura, "101", "$fecha", $servicioId, 1, $cargoFijo, 0, "S"],
                    [$corteId, $clienteId, $numeroFactura, "101", "$fecha", $servicioId, 2, $consumo, 0, "S"],
                    [$corteId, $clienteId, $numeroFactura, "101", "$fecha", $servicioId, 3, 0, $subsidioCf, "S"],
                    [$corteId, $clienteId, $numeroFactura, "101", "$fecha", $servicioId, 4, 0, $subsidioCs, "S"],
                    [$corteId, $clienteId, $numeroFactura, "101", "$fecha", $servicioId, 5, $contribucion, 0, "S"],
                    [$corteId, $clienteId, $numeroFactura, "101", "$fecha", $servicioId, 7, $acuerdoPago, 0, "S"],
                    [$corteId, $clienteId, $numeroFactura, "101", "$fecha", $servicioId, 9, $otrosCobros, 0, "S"],
                    [$corteId, $clienteId, $numeroFactura, "101", "$fecha", $servicioId, 10, $interesMora, 0, "S"],
                ];
            
                // foreach ($detalles as $detalle) {
                //     $requestDet = $this->insert($sqlDetalle, $detalle);
                //     if (empty($requestDet) || $requestDet < 0) {
                //         throw new Exception("Error al guardar en srvdetalle_facturacion");
                //     }
                // }
            }

            return true;
        }

        public function reversaGuardado ($formData) {
            $sql = "DELETE FROM srvcortes_detalle WHERE numero_facturacion = $formData[nuevoNumeroFactura] AND estado_pago = 'S'";
            $this->delete($sql);

            $sql = "UPDATE srvcortes_detalle SET estado_pago = ? WHERE numero_facturacion = $formData[numeroFactura]";
            $request = $this->update($sql, ['S']);
        }
    }
?>