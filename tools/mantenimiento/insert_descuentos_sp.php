<?php
	require "../../comun.inc";
	require "../../funciones.inc";
	require "../../funcionesSP.inc.php";
	session_start();
	$linkbd=conectar_v7();
	ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);

    $corteId = 57; //número de periodo liquidado 
    $fecha = "2026-08-28"; //fecha en que se facturo
    //Colocar los codigos de usuario que le vas asignar el otro cobro, si tiene ceros al inicio del código de usuario debe tener comillas
	$usuarios = [
		"104158",
        "104157",
        "958412",
        "101800",
        "102200",
        "103941",
        "103942",
        "101400",
        "103943",
        "103944",
        "103945",
        "100700",
        "103967",
        "101100",
        "103946",
        "103951",
        "103949",
        "104249",
        "103953",
        "100800",
        "103954",
        "100000",
        "100600",
        "101900",
        "103957",
        "103958",
        "104048",
        "103959",
        "103960",
        "100100",
        "103961",
        "103963",
        "103964",
        "103965",
        "104248",
        "103966",
        "100300",
        "103969",
        "100900",
        "102500",
        "103971",
        "101600",
        "101000",
        "101200",
        "104080",
        "104082",
        "104084",
        "104086",
        "104088",
        "104089",
        "104090",
        "104340",
        "104241",
        "104343",
	];


	foreach ($usuarios as $usuario) {
		$clienteId = encontrarIdClienteCodUsuario($usuario);

		$sqlCorteDetalle = "SELECT numero_facturacion FROM srvcortes_detalle WHERE id_cliente = $clienteId AND id_corte = $corteId AND estado_pago != 'N'";	
		$rowCorteDetalle = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlCorteDetalle));

		$numeroFactura = $rowCorteDetalle['numero_facturacion'];

        $valor = consultaValorFacturaSinDeuda($numeroFactura);

		$sqlUpdateFactura = "UPDATE srvfacturas SET descuento = $valor WHERE corte = $corteId AND num_factura = $numeroFactura AND id_servicio = 3";
		// mysqli_query($linkbd, $sqlUpdateFactura);

		$sqlInsertFactura = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, debito, estado) VALUES (
			$corteId,
			$clienteId,
			$numeroFactura,
			101,
			'$fecha',
			1,
			11,
			$valor,
			'S'
		)";
		// mysqli_query($linkbd, $sqlInsertFactura);
	}

	echo "Proceso terminado";