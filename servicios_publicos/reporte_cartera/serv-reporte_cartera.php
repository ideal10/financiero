<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $out = ['error' => false];

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }
    
    if ($action == "show") {
        $peridosLiquidados = [];

        $sql = "SET lc_time_names = 'es_ES'";
        mysqli_query($linkbd,$sql);

        $sqlCortes = "SELECT numero_corte, UPPER(MONTHNAME(fecha_inicial)), UPPER(MONTHNAME(fecha_final)), YEAR(fecha_inicial), YEAR(fecha_final), fecha_inicial, fecha_final, fecha_impresion, fecha_limite_pago FROM srvcortes WHERE numero_corte > 0 ORDER BY numero_corte DESC";
        $resCortes = mysqli_query($linkbd, $sqlCortes);
        while ($rowCortes = $resCortes instanceof \mysqli_result ? mysqli_fetch_row($resCortes) : null) {

            $datos = [];

            $descripcion = $rowCortes[1] . " " . $rowCortes[3] . " - " . $rowCortes[2] . " " . $rowCortes[4];
            
            array_push($datos, $rowCortes[0]);
            array_push($datos, $descripcion);
            array_push($datos, $rowCortes[5]);
            array_push($datos, $rowCortes[6]);
            array_push($datos, $rowCortes[7]);
            array_push($datos, $rowCortes[8]);
            array_push($peridosLiquidados, $datos);
        }

        $out['periodosLiquidados'] = $peridosLiquidados;
    }

    if ($action == "buscaCartera") {

        $sqlServicios = "SELECT id FROM srvservicios WHERE nombre = 'ACUEDUCTO' ";
        $resServicios = mysqli_query($linkbd, $sqlServicios);
        $rowServicios = $resServicios instanceof \mysqli_result ? mysqli_fetch_row($resServicios) : null;

        $acueducto = $rowServicios[0];

        $sqlServicios = "SELECT id FROM srvservicios WHERE nombre = 'ALCANTARILLADO' ";
        $resServicios = mysqli_query($linkbd, $sqlServicios);
        $rowServicios = $resServicios instanceof \mysqli_result ? mysqli_fetch_row($resServicios) : null;

        $alcantarillado = $rowServicios[0];

        $sqlServicios = "SELECT id FROM srvservicios WHERE nombre = 'ASEO' ";
        $resServicios = mysqli_query($linkbd, $sqlServicios);
        $rowServicios = $resServicios instanceof \mysqli_result ? mysqli_fetch_row($resServicios) : null;

        $aseo = $rowServicios[0];


        $periodo = $_GET['periodo'];
        $datosUsuarios = [];

        $sqlUsuarios = "SELECT C.cod_usuario, T.cedulanit, T.nombre1, T.nombre2, T.apellido1, T.apellido2, T.razonsocial, B.nombre, DC.direccion, E.descripcion, C.id FROM srvclientes AS C INNER JOIN terceros AS T ON C.id_tercero = T.id_tercero INNER JOIN srvdireccion_cliente AS DC ON C.id = DC.id_cliente INNER JOIN srvbarrios AS B ON C.id_barrio = B.id INNER JOIN srvestratos AS E ON C.id_estrato = E.id WHERE C.estado = 'S' ORDER BY C.id_ruta ASC, C.codigo_ruta ASC";
        $resUsuarios = mysqli_query($linkbd, $sqlUsuarios);
        while ($rowUsuarios = $resUsuarios instanceof \mysqli_result ? mysqli_fetch_row($resUsuarios) : null) {

            $valorAcueducto = 0;
            $valorAlcantarillado = 0;
            $valorAseo = 0;
            $valorTotal = 0;
            $diasMora = 0;
            $datos = [];
            $nombreSuscriptor = "";

            if ($rowUsuarios[6] == "") {

                $nombreSuscriptor = $rowUsuarios[2] . " " . $rowUsuarios[3] . " " . $rowUsuarios[4] . " " . $rowUsuarios[5];
            }
            else {
                $nombreSuscriptor = $rowUsuarios[6];
            }

            $nombreSuscriptor = Quitar_Espacios($nombreSuscriptor);


            $sqlValidaPago = "SELECT estado_pago, numero_facturacion FROM srvcortes_detalle WHERE id_cliente = $rowUsuarios[10] AND id_corte = $periodo";
            $resValidaPago = mysqli_query($linkbd, $sqlValidaPago);
            $rowValidaPago = $resValidaPago instanceof \mysqli_result ? mysqli_fetch_row($resValidaPago) : null;

            if ($rowValidaPago[0] == 'S' || $rowValidaPago[0] == 'V') {

                $sqlDetallesFactura = "SELECT SUM(credito), SUM(debito), id_servicio FROM srvdetalles_facturacion WHERE numero_facturacion = $rowValidaPago[1] GROUP BY (id_servicio)";
                $resDetallesFactura = mysqli_query($linkbd, $sqlDetallesFactura);
                while ($rowDetallesFactura = $resDetallesFactura instanceof \mysqli_result ? mysqli_fetch_row($resDetallesFactura) : null) {
                    
                    switch ($rowDetallesFactura[2]) {
                        case $acueducto:
                            $valorAcueducto = $rowDetallesFactura[0] - $rowDetallesFactura[1];
                            break;

                        case $alcantarillado:
                            $valorAlcantarillado = $rowDetallesFactura[0] - $rowDetallesFactura[1];
                            break;

                        case $aseo:
                            $valorAseo = $rowDetallesFactura[0] - $rowDetallesFactura[1];
                            break;
                    }
                }
            }

            $sqlUltPago = "SELECT id FROM srvcortes_detalle WHERE id_cliente = $rowUsuarios[10] AND estado_pago = 'P' AND id_corte <= $periodo ORDER BY id DESC LIMIT 1";
            $resUltPago = mysqli_query($linkbd, $sqlUltPago);
            $rowUltPago = $resUltPago instanceof \mysqli_result ? mysqli_fetch_row($resUltPago) : null; 

            if ($rowUltPago[0] <> "") {

                $sqlMora = "SELECT estado_pago FROM srvcortes_detalle WHERE id_cliente = $rowUsuarios[10] AND estado_pago = 'V' AND id > $rowUltPago[0] AND id_corte <= $periodo";
                $resMora = mysqli_query($linkbd, $sqlMora);
                $mesesVencidos = $resMora instanceof \mysqli_result ? mysqli_num_rows($resMora) : null;
                $diasMora = 30 * $mesesVencidos;
            }
            else {
                $sqlMora = "SELECT estado_pago FROM srvcortes_detalle WHERE id_cliente = $rowUsuarios[10] AND estado_pago = 'V' AND id_corte <= $periodo";
                $resMora = mysqli_query($linkbd, $sqlMora);
                $mesesVencidos = $resMora instanceof \mysqli_result ? mysqli_num_rows($resMora) : null;
                $diasMora = 30 * $mesesVencidos;
            }
        
            $valorTotal = $valorAcueducto + $valorAseo + $valorAlcantarillado; 
            $valorTotal = ceil ($valorTotal / 100) * 100;

            array_push($datos, $rowUsuarios[0]);
            array_push($datos, $rowUsuarios[1]);
            array_push($datos, $nombreSuscriptor);
            array_push($datos, $rowUsuarios[7]);
            array_push($datos, $rowUsuarios[8]);
            array_push($datos, $rowUsuarios[9]);
            array_push($datos, $valorAcueducto);
            array_push($datos, $valorAlcantarillado);
            array_push($datos, $valorAseo);
            array_push($datos, $diasMora);
            array_push($datos, $valorTotal);
            array_push($datosUsuarios, $datos);
        }

        

        $out['datosUsuarios'] = $datosUsuarios;
    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();