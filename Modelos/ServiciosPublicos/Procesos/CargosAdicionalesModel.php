<?php

class CargosAdicionalesModel extends Mysql
{
    private $fecha;
    private $usuarioId;
    private $valorTotal;
    private $estado;

    public function __construct()
    {
        parent::__construct();
    }

    public function getAllOtrosCobrosByEstado($estado, $campoBusqueda, $servicioId, $limitePagina, $paginaActual)
    {
        $limit = $filtroBusqueda = $filtroServicio = "";

        $inicio = ($paginaActual - 1) * $limitePagina;

        if (!empty($limitePagina)) {
            $limit = "LIMIT $inicio, $limitePagina";
        }

        if (!empty($campoBusqueda)) {
            $filtroBusqueda = " AND otro_cobro.nombre LIKE %$campoBusqueda%";
        }

        if ($servicioId) {
            $filtroServicio = " AND otro_cobro.servicio_id = $servicioId";
        }

        $sql = "
            SELECT otro_cobro.id, otro_cobro.nombre, otro_cobro.valor_cobro, otro_cobro.servicio_id, servicio.nombre AS nombre_servicio
            FROM srv_otros_cobros otro_cobro
            INNER JOIN srvservicios servicio ON servicio.id = otro_cobro.servicio_id
            WHERE otro_cobro.estado = '$estado'
            $filtroBusqueda
            $filtroServicio
            ORDER BY otro_cobro.id ASC
            $limit
        ";
        $row = $this->select_all($sql);

        $sqlTotal = "
            SELECT COUNT(*) AS total
            FROM srv_otros_cobros otro_cobro
            INNER JOIN srvservicios servicio ON servicio.id = otro_cobro.servicio_id
            WHERE otro_cobro.estado = '$estado'
            $filtroBusqueda
            $filtroServicio
        ";
        $totalRegistros = $this->select($sqlTotal)["total"];
        $totalPages = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros / $limitePagina) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        return ["data" => $row, "total" => $totalPages];
    }

    public function getUlimoPeriodoLiquidado()
    {
        $sql = "
            SELECT MAX(numero_corte) AS periodo_liquidado
            FROM srvcortes
        ";
        return $this->select($sql);
    }

    public function getEstadoFactura(int $clienteId, int $periodoLiquidado)
    {
        $sql = "
            SELECT estado_pago
            FROM srvcortes_detalle
            WHERE id_cliente = $clienteId AND id_corte = $periodoLiquidado AND estado_pago <> 'N'
        ";
        $result = $this->select($sql);
        if (empty($result) || !isset($result['estado_pago'])) {
            return null;
        }
        return $result['estado_pago'];
    }

    public function insertCargosAdicionales(array $datosCabecera,  array $datosDetalle)
    {
        $sqlDetalle = "
            INSERT INTO srv_cargos_adicionales_detalle (id_cargo_adicional, id_otro_cobro, valor_cobro, tipo_cobro, numero_cuotas, estado)
            VALUES (?, ?, ?, ?, ?, ?)
        ";

        try {
            $this->beginTransaction();

            $sqlCabecera = "
                INSERT INTO srv_cargos_adicionales_cliente (fecha, id_cliente, valor_total, estado)
                VALUES (?, ?, ?, ?)
            ";

            $this->fecha = $datosCabecera['fecha'];
            $this->usuarioId = $datosCabecera['usuario_id'];
            $this->valorTotal = $datosCabecera['valor_total'];
            $this->estado = $datosCabecera['estado'];

            $requestId = $this->insert($sqlCabecera, [
                $this->fecha,
                $this->usuarioId,
                $this->valorTotal,
                $this->estado
            ]);

            foreach ($datosDetalle as $item) {
                $estadoCobro = $item['tipo_cobro'] == 'I' ? "C" : "P";

                $requestDetalleId = $this->insert($sqlDetalle, [
                    $requestId,
                    $item['otro_cobro_id'],
                    $item['valor'],
                    $item['tipo_cobro'],
                    $item['numero_cuotas'],
                    $estadoCobro
                ]);

                //La inserción del detalle fue exitosa
                if ($requestDetalleId > 0) {
                    if ($item['tipo_cobro'] == 'F') {
                        $numeroCuotas = intval($item['numero_cuotas']);
                        if ($numeroCuotas > 0) {
                            $sqlCuotas = "
                                INSERT INTO srv_cargos_adicionales_cuotas (id_detalle, numero_cuota, valor_cuota, corte, estado)
                                VALUES (?, ?, ?, ?, ?)
                            ";

                            if ($numeroCuotas <= 0) {
                                return false;
                            }

                            // Distribuir el valor entre las cuotas y ajustar la última por redondeo
                            $valorPorCuota = round($item['valor'] / $numeroCuotas, 2);
                            $periodo = $this->getUlimoPeriodoLiquidado();
                            $ultimoPeriodo = isset($periodo['periodo_liquidado']) ? (int)$periodo['periodo_liquidado'] : null;

                            for ($i = 1; $i <= $numeroCuotas; $i++) {
                                if ($i < $numeroCuotas) {
                                    $valorCuota = $valorPorCuota;
                                } else {
                                    // Ajuste final para cubrir cualquier diferencia por redondeo
                                    $valorCuota = round($item['valor'] - ($valorPorCuota * ($numeroCuotas - 1)), 2);
                                }

                                $corte = $ultimoPeriodo !== null ? $ultimoPeriodo + $i : null;
                                $estado = 'P'; // pendiente

                                $this->insert($sqlCuotas, [$requestDetalleId, $i, $valorCuota, $corte, $estado]);
                            }
                        }
                    } else if ($item['tipo_cobro'] == 'I') {

                    }
                }
            }

            $this->commit();
            return ["status" => true, "msg" => "Cargos adicionales guardado con exito", "id" => $requestId];
        } catch (Exception $e) {
            $this->rollBack();
            return ["status" => false, "msg" => $e->getMessage()];
        }
    }

    public function insertCargoAdicionalInmediato(int $usuarioId, int $servicioId, float $valorCobro) {
        $periodoLiquidado = $this->getUlimoPeriodoLiquidado();

        $sqlFacturas = "
            UPDATE srvfacturas
            SET venta_medidor =+ ?
            WHERE corte = $periodoLiquidado AND cliente = $usuarioId AND id_servicio = $servicioId
        ";
        $this->update($sqlFacturas, [$valorCobro]);
    }
}
