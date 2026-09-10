<?php
	require "../../comun.inc";
	require "../../funciones.inc";
	require "../../funcionesSP.inc.php";
	session_start();
	$linkbd=conectar_v7();
	ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);

    $corteId = 29; //número de periodo liquidado 
    $valor = 97755; //valor del otro cobro a asignar
    $fecha = "2026-06-12"; //fecha en que se facturo
    //Colocar los codigos de usuario que le vas asignar el otro cobro, si tiene ceros al inicio del código de usuario debe tener comillas
	$usuarios = [
		
	];


	foreach ($usuarios as $usuario) {
		$clienteId = encontrarIdClienteCodUsuario($usuario);

		$sqlCorteDetalle = "SELECT numero_facturacion FROM srvcortes_detalle WHERE id_cliente = $clienteId AND id_corte = $corteId AND estado_pago != 'N'";	
		$rowCorteDetalle = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlCorteDetalle));

		$numeroFactura = $rowCorteDetalle['numero_facturacion'];

		$sqlUpdateFactura = "UPDATE srvfacturas SET venta_medidor = $valor WHERE corte = $corteId AND num_factura = $numeroFactura AND id_servicio = 1";
		mysqli_query($linkbd, $sqlUpdateFactura);

		$sqlInsertFactura = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, estado) VALUES (
			$corteId,
			$clienteId,
			$numeroFactura,
			101,
			'$fecha',
			1,
			9,
			$valor,
			'S'
		)";
		mysqli_query($linkbd, $sqlInsertFactura);
	}

	echo "Proceso terminado";