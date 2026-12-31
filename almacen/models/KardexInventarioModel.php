<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class Kardex extends Mysql{
        public function getAllBodegas() {
            $sql_bodegas = "SELECT id_cc AS id, nombre FROM almbodegas WHERE estado = 'S'";
            $row_bodegas = $this->select_all($sql_bodegas);
            return $row_bodegas;
        }

        public function getNameArticulo($cod_articulo) {
            $sql = "SELECT nombre FROM almarticulos WHERE CONCAT(grupoinven,codigo) = '$cod_articulo'";
            $row = $this->select($sql);
            if ($row["nombre"] != "") {
                return ["status"=>true,"nombre"=>$row["nombre"]];
            } else {
                return ["status"=>false,"nombre"=>""];
            }
        }

        public function getDataKardexNoContable($data) {
            $filtroFechas = $filtroCodArticulo = $bodega_id = "";
            $bodega_id = $data["bodega_id"];
            $fecha_ini = $data["fecha_ini"];
            $fecha_fin = $data["fecha_fin"];
            $kardex = [];
            $kardex_global = [];
            
            if ($data["cod_articulo"] != "") {
                $filtroCodArticulo = " AND det.codart = $data[cod_articulo] ";
            }

            if ($fecha_ini != "" && $fecha_fin != "") {
                $filtroFechas = " AND cab.fecha BETWEEN '$fecha_ini' AND '$fecha_fin' ";
            }

            $sql_articulos = "SELECT DISTINCT det.codart AS cod_articulo FROM almginventario_det AS det
            JOIN almginventario AS cab ON det.codigo = cab.consec AND CONCAT(det.tipomov, det.tiporeg) = CONCAT(cab.tipomov, cab.tiporeg)
            WHERE det.bodega = $bodega_id $filtroCodArticulo $filtroFechas
            ORDER BY det.codart";
            $row_articulos = $this->select_all($sql_articulos);
        
            foreach ($row_articulos as $key => $articulo) {
                $nombre_articulo = $this->getNameArticulo($articulo["cod_articulo"])["nombre"];

                $kardex = [
                    "articulo" => $articulo["cod_articulo"] . " - " . $nombre_articulo,
                    "data" => [],
                    "cantidad_total" => 0,
                    "valor_total" => 0
                ];

                if ($fecha_ini != "" && $fecha_fin != "") {
                    $sql_saldo = "SELECT 
                    SUM(det.cantidad_entrada) AS total_cantidad_entrada,
                    SUM(det.cantidad_entrada * det.valorunit) AS total_valor_entradas,
                    SUM(det.cantidad_salida) AS total_cantidad_salida,
                    SUM(det.cantidad_salida * det.valorunit) AS total_valor_salidas
                    FROM almginventario_det AS det 
                    JOIN almginventario AS cab ON det.codigo = cab.consec AND CONCAT(det.tipomov, det.tiporeg) = CONCAT(cab.tipomov, cab.tiporeg)
                    WHERE det.bodega = '$bodega_id' AND det.codart = $articulo[cod_articulo] AND cab.fecha < '$fecha_ini'";
                    $row_saldo = $this->select($sql_saldo);

                    $saldo_cantidad = $row_saldo["total_cantidad_entrada"] - $row_saldo["total_cantidad_salida"];
                    $saldo_total = round(($row_saldo["total_valor_entradas"] - $row_saldo["total_valor_salidas"]), 2);
                    $saldo_unitario = $saldo_total != 0 ? round(($saldo_total / $saldo_cantidad), 2) : 0;
                    $saldo = [
                        "fecha" => "N/A",
                        "movimiento" => "Saldo anterior",
                        "documento" => "N/A",
                        "valor_unitario_entrada" => 0,
                        "cantidad_entrada" => 0,
                        "valor_total_entrada" => 0,
                        "valor_unitario_salida" => 0,
                        "cantidad_salida" => 0,
                        "valor_total_salida" => 0,
                        "valor_unitario_saldo" => $saldo_unitario,
                        "cantidad_saldo" => $saldo_cantidad,
                        "valor_total_saldo" => $saldo_total,
                    ];

                    array_push($kardex["data"], $saldo);
                } else {
                    $saldo = [
                        "fecha" => "N/A",
                        "movimiento" => "Saldo anterior",
                        "documento" => "N/A",
                        "valor_unitario_entrada" => 0,
                        "cantidad_entrada" => 0,
                        "valor_total_entrada" => 0,
                        "valor_unitario_salida" => 0,
                        "cantidad_salida" => 0,
                        "valor_total_salida" => 0,
                        "valor_unitario_saldo" => 0,
                        "cantidad_saldo" => 0,
                        "valor_total_saldo" => 0,
                    ];

                    array_push($kardex["data"], $saldo);
                }

                $sql_movimientos = "SELECT cab.fecha, cab.consec AS consecutivo, det.cantidad_entrada, det.cantidad_salida, det.valorunit AS valor_unitario, det.valortotal AS valor_total,
                CONCAT(cab.tipomov, cab.tiporeg) AS tipo_movimiento
                FROM almginventario_det AS det 
                JOIN almginventario AS cab
                ON det.codigo = cab.consec AND CONCAT(det.tipomov, det.tiporeg) = CONCAT(cab.tipomov, cab.tiporeg)
                WHERE det.bodega = '$bodega_id' AND det.codart = $articulo[cod_articulo] AND cab.estado != 'N' $filtroFechas
                ORDER BY cab.codigo ASC";
                $row_movimientos = $this->select_all($sql_movimientos);

                foreach ($row_movimientos as $key => $movimiento) {
                    $mov = [];
                    
                    $tipo_movimiento = $movimiento["cantidad_entrada"] != 0 ? "Entrada" : "Salida";

                    switch ($movimiento["tipo_movimiento"]) {
                        case '101':
                            $nombre_movimiento = "Entrada por compra";
                            break;

                        case '104':
                            $nombre_movimiento = "Entrada por ajuste";
                            break;

                        case '107':
                            $nombre_movimiento = "Entrada por donación";
                            break;

                        case '203':
                            $nombre_movimiento = "Salida por devolutivos";
                            break;
                        
                        case '206':
                            $nombre_movimiento = "Salida gasto";
                            break;
                        
                        case '301':
                            $nombre_movimiento = "Reversión entrada por compra";
                            break;
                    
                        case '304':
                            $nombre_movimiento = "Reversión entrada por ajuste";
                            break;

                        case '307':
                            $nombre_movimiento = "Reversión entrada por donación";
                            break;

                        case '403':
                            $nombre_movimiento = "Reversión salida por devolutivos";
                            break;

                        case '406':
                            $nombre_movimiento = "Reversión salida por gasto";
                            break;
                        default:
                            $nombre_movimiento = "N/A";
                            break;
                    }
                    
                    $mov = [
                        "fecha" => $movimiento["fecha"],
                        "movimiento" => $nombre_movimiento,
                        "documento" => $movimiento["consecutivo"],
                        "valor_unitario_entrada" => 0,
                        "cantidad_entrada" => 0,
                        "valor_total_entrada" => 0,
                        "valor_unitario_salida" => 0,
                        "cantidad_salida" => 0,
                        "valor_total_salida" => 0,
                        "valor_unitario_saldo" => 0,
                        "cantidad_saldo" => 0,
                        "valor_total_saldo" => 0,
                    ];

                    if ($tipo_movimiento == "Entrada") {
                        $mov["valor_unitario_entrada"] = $movimiento["valor_unitario"];
                        $mov["cantidad_entrada"] = $movimiento["cantidad_entrada"];
                        $mov["valor_total_entrada"] = $movimiento["valor_total"];
                    } else if ($tipo_movimiento == "Salida") {
                        $mov["valor_unitario_salida"] = $movimiento["valor_unitario"];
                        $mov["cantidad_salida"] = $movimiento["cantidad_salida"];
                        $mov["valor_total_salida"] = $movimiento["valor_total"];
                    }

                    $posicion = count($kardex["data"]) - 1;
                    $mov["valor_unitario_saldo"] = $mov["valor_unitario_entrada"] - $mov["valor_unitario_salida"] + $kardex["data"][$posicion]["valor_unitario_saldo"];
                    $mov["cantidad_saldo"] = $mov["cantidad_entrada"] - $mov["cantidad_salida"] + $kardex["data"][$posicion]["cantidad_saldo"];
                    $mov["valor_total_saldo"] = $mov["valor_total_entrada"] - $mov["valor_total_salida"] + $kardex["data"][$posicion]["valor_total_saldo"];

                    array_push($kardex["data"], $mov);
                }

                $posicion = count($kardex["data"]) - 1;
                $kardex["cantidad_total"] = $kardex["data"][$posicion]["cantidad_saldo"];
                $kardex["valor_total"] = $kardex["data"][$posicion]["valor_total_saldo"];;

                array_push($kardex_global, $kardex);
                $kardex = [];
            }
            
            return $kardex_global;
        }
    }
?>
