<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
    require "funcionesSP.inc.php";
	session_start();
	$linkbd = conectar_v7();
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
	$scroll=$_GET['scrtop'];
	$totreg=$_GET['totreg'];
	$idcta=$_GET['idcta'];
	$altura=$_GET['altura'];
	$filtro="'".$_GET['filtro']."'";
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=utf8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/calendario.js"></script>
		<script type="text/javascript" src="css/programas.js"></script>

		<script>	
           
		</script>

		<?php titlepag();?>

	</head>

	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("serv");?></tr>
			<tr>
				<td colspan="3" class="cinta">
                    <a class="mgbt"><img src="imagenes/add2.png"/></a>
					<a class="mgbt"><img src="imagenes/guardad.png" title="Guardar"/></a>
					<a href="serv-buscarLiquidacion.php" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
					<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
					<a onclick="" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
                </td>
			</tr>
		</table>
        
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
		</div>

		<form name="form2" method="post" action="">
			<?php
                $idCliente = $_GET['cliente'];
                $numeroFactura = $_GET['factura'];

				if(@$_POST['oculto'] == "")
				{
					$sqlCliente = "SELECT id_tercero, cod_usuario, cod_catastral, id_estrato, zona_uso, id_ruta, codigo_ruta FROM srvclientes WHERE id = '$idCliente'";
                    $rowCliente = mysqli_fetch_row(mysqli_query($linkbd,$sqlCliente));

                    $sqlEstrato = "SELECT descripcion, tipo FROM srvestratos WHERE id = $rowCliente[3]";
                    $rowEstrato = mysqli_fetch_row(mysqli_query($linkbd,$sqlEstrato));

                    $sqlTipoUso = "SELECT nombre FROM srvtipo_uso WHERE id = $rowEstrato[1]";
                    $rowTipoUso = mysqli_fetch_row(mysqli_query($linkbd,$sqlTipoUso));

                    $sqlZonaUso = "SELECT nombre FROM srvusozona WHERE id = $rowCliente[4]";
                    $rowZonaUso = mysqli_fetch_row(mysqli_query($linkbd,$sqlZonaUso));

                    $sqlDireccion = "SELECT direccion FROM srvdireccion_cliente WHERE id = $idCliente";
                    $rowDireccion = mysqli_fetch_row(mysqli_query($linkbd,$sqlDireccion));

                    $sqlRuta = "SELECT nombre FROM srvrutas WHERE id = $rowCliente[5]";
                    $rowRuta = mysqli_fetch_row(mysqli_query($linkbd,$sqlRuta));

                    $sqlCorteDet = "SELECT id_corte, estado_pago FROM srvcortes_detalle WHERE numero_facturacion = $numeroFactura";
                    $rowCorteDet = mysqli_fetch_row(mysqli_query($linkbd,$sqlCorteDet));

                    $sqlCorte = "SELECT fecha_inicial, fecha_final, fecha_limite_pago FROM srvcortes WHERE numero_corte = $rowCorteDet[0]";
                    $rowCorte = mysqli_fetch_row(mysqli_query($linkbd,$sqlCorte));

                    $_POST['documentoSuscriptor'] = buscaDocumentoTerceroConId($rowCliente[0]);
                    $_POST['nombreSuscriptor'] = buscaNombreTerceroConId($rowCliente[0]);
                    $_POST['codUsuario'] = $rowCliente[1];
                    $_POST['codCatastral'] = $rowEstrato[0];
                    $_POST['estrato'] = $rowEstrato[0];
                    $_POST['tipoUso'] = $rowTipoUso[0];
                    $_POST['zonaUso'] = $rowZonaUso[0];
                    $_POST['direccion'] = $rowDireccion[0];
                    $_POST['ruta'] = $rowRuta[0];
                    $_POST['codigoRuta'] = $rowCliente[6];
                    $_POST['numeroFactura'] = $numeroFactura;
                    $_POST['fechaInicial'] = $rowCorte[0];
                    $_POST['fechaFinal'] = $rowCorte[1];
                    $_POST['fechaLimite'] = $rowCorte[2];
                    switch ($rowCorteDet[1]) {
                        case 'S':
                            $_POST['estadoPago'] = "PENDIENTE";
                            break;
                        
                        case 'P':
                            $_POST['estadoPago'] = "PAGO";
                            break;                            

                        case 'V':
                            $_POST['estadoPago'] = "VENCIDO";
                            break;

                        case 'R':
                            $_POST['estadoPago'] = "REVERSADO";
                            break;

                        case 'A':
                            $_POST['estadoPago'] = "ACUERDO PAGO";
                            break;

                        default:
                            $_POST['estadoPago'] = "NO APLICA";
                            break;
                    }

                    $sqlFacturas = "SELECT cargo_f, consumo_b, consumo_c, consumo_s, subsidio_cf, subsidio_cb, subsidio_cc, subsidio_cs, contribucion_cf, contribucion_cb, contribucion_cc, contribucion_cs, deuda_anterior, abonos, acuerdo_pago, venta_medidor, interes_mora, alumbrado, estado, id_servicio FROM srvfacturas WHERE num_factura = $numeroFactura AND estado = 'ACTIVO'";
                    $resFacturas = mysqli_query($linkbd,$sqlFacturas);
                    while($rowFacturas = mysqli_fetch_row($resFacturas))
                    {
                        $cf = number_format($rowFacturas[0], 2, '.', '');
                        $cb = number_format($rowFacturas[1], 2, '.', '');
                        $cc = number_format($rowFacturas[2], 2, '.', '');
                        $cs = number_format($rowFacturas[3], 2, '.', '');
                        $sb_cf = number_format($rowFacturas[4], 2, '.', '');
                        $sb_cb = number_format($rowFacturas[5], 2, '.', '');
                        $sb_cc = number_format($rowFacturas[6], 2, '.', '');
                        $sb_cs = number_format($rowFacturas[7], 2, '.', '');
                        $cb_cf = number_format($rowFacturas[8], 2, '.', '');
                        $cb_cb = $rowFacturas[9] + $rowFacturas[10] + $rowFacturas[11];
                        $cb_cb = number_format($cb_cb, 2, '.', '');
                        $deuda_anterior = number_format($rowFacturas[12], 2, '.', '');
                        $abonos = number_format($rowFacturas[13], 2, '.', '');
                        $acuero_p = number_format($rowFacturas[14], 2, '.', '');
                        $venta_m = number_format($rowFacturas[15], 2, '.', '');
                        $interes_m = number_format($rowFacturas[16], 2, '.', '');
                        $alumbrado = number_format($rowFacturas[17], 2, '.', '');

                        $subTotal = $cf + $cb + $cc + $cs + $cb_cf + $cb_cb + $cb_cc + $cb_cs + $deuda_anterior + $acuero_p + $venta_m + $interes_m + $alumbrado - $sb_cf - $sb_cb - $sb_cc - $sb_cs - $abonos;
                        $subTotal = ($subTotal / 100);
                        $subTotal = ceil($subTotal);
                        $subTotal = $subTotal * 100;	
                        $total += $subTotal;
                        $total = number_format($total, 2, '.', '');
                    }

                    $_POST['valorTotal'] = $total;
				}
			?>
            <div>
                <table class="inicio grande">
                    <tr>
                        <td class="titulos" colspan="10">.: Datos de Usuario</td>
                    </tr>
                    
                    <tr>
                        <td class="tamano01" style="width: 10%;">Documento Usuario</td>
                        <td style="width: 9%;">
                            <input type="text" name="documentoSuscriptor" id="documentoSuscriptor" value="<?php echo @ $_POST['documentoSuscriptor'];?>" style="text-align:center;" readonly/>
                        </td>

                        <td class="tamano01" style="width: 10%;">Nombre Suscriptor</td>
                        <td style="width: 9%;">
                            <input type="text" name="nombreSuscriptor" id="nombreSuscriptor" value="<?php echo @ $_POST['nombreSuscriptor'];?>" style="width: 309%;" readonly/>
                        </td>

                        <td style="width: 28%;" colspan="2"></td>

                        <td rowspan="10">
                            <img src="imagenes/usuario-factura.png" height="100px" alt="Usuario">
                        </td>
                    </tr>

                    <tr>
                        <td class="tamano01" style="width: 10%;">Código Usuario</td>
                        <td>
                            <input type="text" name="codUsuario" id="codUsuario" value="<?php echo @ $_POST['codUsuario'];?>" style="text-align:center;" readonly/>
                        </td>

                        <td class="tamano01" style="width: 10%;">Código Catastral</td>
                        <td>
                            <input type="text" name="codCatastral" id="codCatastral" value="<?php echo @ $_POST['codCatastral'];?>" style="text-align:center;" readonly/>
                        </td>
                    </tr>   

                    <tr>
                        <td class="tamano01" style="width: 10%;">Estrato</td>
                        <td>
                            <input type="text" name="estrato" id="estrato" value="<?php echo @ $_POST['estrato'];?>" style="text-align:center;" readonly/>
                        </td>

                        <td class="tamano01" style="width: 10%;">Tipo de uso</td>
                        <td>
                            <input type="text" name="tipoUso" id="tipoUso" value="<?php echo @ $_POST['tipoUso'];?>" style="text-align:center;" readonly/>
                        </td>

                        <td class="tamano01" style="width: 10%;">Zona de uso</td>
                        <td style="width: 28%;">
                            <input type="text" name="zonaUso" id="zonaUso" value="<?php echo @ $_POST['zonaUso'];?>" style="text-align:center;" readonly/>
                        </td>
                    </tr>

                    <tr>
                        <td class="tamano01" style="width: 10%;">Dirección</td>
                        <td>
                            <input type="text" name="direccion" id="direccion" value="<?php echo @ $_POST['direccion'];?>"  readonly/>
                        </td>

                        <td class="tamano01" style="width: 10%;">Ruta</td>
                        <td>
                            <input type="text" name="ruta" id="ruta" value="<?php echo @ $_POST['ruta'];?>" style="text-align:center;" readonly/>
                        </td>

                        <td class="tamano01" style="width: 10%;">Código Ruta</td>
                        <td style="width: 28%;">
                            <input type="text" name="codigoRuta" id="codigoRuta" value="<?php echo @ $_POST['codigoRuta'];?>" style="text-align:center;" readonly/>
                        </td>
                    </tr>
                </table>

                <table class="inicio grande">
                    <tr>
                        <td class="titulos" colspan="7">.: Información de Factura</td>
                    </tr>
                    
                    <tr>
                        <td class="tamano01" style="width: 10%;">Número Factura</td>
                        <td style="width: 9%;">
                            <input type="text" name="numeroFactura" id="numeroFactura" value="<?php echo @ $_POST['numeroFactura'];?>" style="text-align: center;" readonly/>
                        </td>

                        <td class="tamano01" style="width: 10%;">Valor Total</td>
                        <td style="width: 9%;">
                            <input type="text" name="valorTotal" id="valorTotal" value="<?php echo @ $_POST['valorTotal'];?>" style="text-align: center;" readonly/>
                        </td>

                        <td class="tamano01" style="width: 10%;">Estado Pago</td>
                        <td style="width: 29%;">
                            <input type="text" name="estadoPago" id="estadoPago" value="<?php echo @ $_POST['estadoPago'];?>" style="text-align: center;" readonly/>
                        </td>

                        <td rowspan="10">
                            <img src="imagenes/factura-liquidacion.png" height="60px" alt="Usuario">
                        </td>
                    </tr>

                    <tr>
                        <td class="tamano01" style="width: 10%;">Inicio Periodo Liquidación</td>
                        <td>
                            <input type="text" name="fechaInicial" id="fechaInicial" value="<?php echo @ $_POST['fechaInicial'];?>" style="text-align: center;" readonly/>
                        </td>

                        <td class="tamano01" style="width: 10%;">Final Periodo Liquidación</td>
                        <td>
                            <input type="text" name="fechaFinal" id="fechaFinal" value="<?php echo @ $_POST['fechaFinal'];?>" style="text-align: center;" readonly/>
                        </td>

                        <td class="tamano01" style="width: 10%;">Fecha Limite de Pago</td>
                        <td style="width: 29%;">
                            <input type="text" name="fechaLimite" id="fechaLimite" value="<?php echo @ $_POST['fechaLimite'];?>" style="text-align: center;" readonly/>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="subpantalla" style="overflow-x: hidden;">
                <table class="inicio">
                    <tr><td class="titulos" colspan="21">.: Informaci&oacute;n Servicios</td></tr>

                    <tr class="titulos2" style="text-align: center; height: 30px;">
                        <td>Servicio</td>
                        <td>Lectura Anterior</td>
                        <td>Lectura Actual</td>
                        <td>Consumo</td>
                        <td>Cargo Fijo</td>
                        <td>Consumo Basico</td>
                        <td>Consumo Complementario</td>
                        <td>Consumo Suntuario</td>
                        <td>Subsidio CF</td>
                        <td>Subsidio CB</td>
                        <td>Subsidio CC</td>
                        <td>Subsidio CS</td>
                        <td>Contribución CF</td>
                        <td>Contribución Consumo</td>
                        <td>Acuerdo de Pago</td>
                        <td>Venta Medidor</td>
                        <td>Alumbrado</td>
                        <td>Deuda Anterior</td>
                        <td>Interes mora</td>
                        <td>Abono</td>
                        <td>Total</td>
                    </tr>

                    <?php
                        $iter  = 'saludo1a';
                        $iter2 = 'saludo2';

                        $sqlCorteDet = "SELECT id_corte, estado_pago FROM srvcortes_detalle WHERE numero_facturacion = $numeroFactura";
                        $rowCorteDet = mysqli_fetch_row(mysqli_query($linkbd,$sqlCorteDet));
                        $corteActual = $rowCorteDet[0];
                        $corteAnterior = $corteActual - 1;

                        $sqlFacturas = "SELECT cargo_f, consumo_b, consumo_c, consumo_s, subsidio_cf, subsidio_cb, subsidio_cc, subsidio_cs, contribucion_cf, contribucion_cb, contribucion_cc, contribucion_cs, deuda_anterior, abonos, acuerdo_pago, venta_medidor, interes_mora, alumbrado, estado, id_servicio FROM srvfacturas WHERE num_factura = $numeroFactura AND estado = 'ACTIVO'";
                        $resFacturas = mysqli_query($linkbd,$sqlFacturas);
                        while($rowFacturas = mysqli_fetch_row($resFacturas))
                        {
                            $lecturaAnt = buscaLectura($idCliente, $corteAnterior, $rowFacturas[19]);
                            $lecturaAct = buscaLectura($idCliente, $corteActual, $rowFacturas[19]);
                            $consumo = buscaConsumo($idCliente, $corteActual, $rowFacturas[19]);
                            $cf = number_format($rowFacturas[0], 2, '.', '');
                            $cb = number_format($rowFacturas[1], 2, '.', '');
                            $cc = number_format($rowFacturas[2], 2, '.', '');
                            $cs = number_format($rowFacturas[3], 2, '.', '');
                            $sb_cf = number_format($rowFacturas[4], 2, '.', '');
                            $sb_cb = number_format($rowFacturas[5], 2, '.', '');
                            $sb_cc = number_format($rowFacturas[6], 2, '.', '');
                            $sb_cs = number_format($rowFacturas[7], 2, '.', '');
                            $cb_cf = number_format($rowFacturas[8], 2, '.', '');
                            $cb_cb = $rowFacturas[9] + $rowFacturas[10] + $rowFacturas[11];
                            $cb_cb = number_format($cb_cb, 2, '.', '');
                            $deuda_anterior = number_format($rowFacturas[12], 2, '.', '');
                            $abonos = number_format($rowFacturas[13], 2, '.', '');
                            $acuero_p = number_format($rowFacturas[14], 2, '.', '');
                            $venta_m = number_format($rowFacturas[15], 2, '.', '');
                            $interes_m = number_format($rowFacturas[16], 2, '.', '');
                            $alumbrado = number_format($rowFacturas[17], 2, '.', '');

                            $sqlServicio = "SELECT nombre FROM srvservicios WHERE id = $rowFacturas[19]";
                            $rowServicio = mysqli_fetch_row(mysqli_query($linkbd,$sqlServicio));

                            $servicio = $rowServicio[0];

                            $subTotal = $cf + $cb + $cc + $cs + $cb_cf + $cb_cb + $cb_cc + $cb_cs + $deuda_anterior + $acuero_p + $venta_m + $interes_m + $alumbrado - $sb_cf - $sb_cb - $sb_cc - $sb_cs - $abonos;
                            $subTotal = number_format($subTotal, 2, '.', '');
                    ?>
                        <tr class='<?php echo $iter ?>' style='text-align:center; text-transform:uppercase; height: 30px;'>
                            
                            <td><?php echo $servicio ?></td>
                            <td><?php echo $lecturaAnt ?></td>
                            <td><?php echo $lecturaAct ?></td>
                            <td><?php echo $consumo ?></td>
                            <td><?php echo $cf ?></td>
                            <td><?php echo $cb ?></td>
                            <td><?php echo $cc ?></td>
                            <td><?php echo $cs ?></td>
                            <td><?php echo $sb_cf ?></td>
                            <td><?php echo $sb_cb ?></td>
                            <td><?php echo $sb_cc ?></td>
                            <td><?php echo $sb_cs ?></td>
                            <td><?php echo $cb_cf ?></td>
                            <td><?php echo $cb_cb ?></td>
                            <td><?php echo $acuero_p ?></td>
                            <td><?php echo $venta_m ?></td>
                            <td><?php echo $alumbrado ?></td>
                            <td><?php echo $deuda_anterior ?></td>
                            <td><?php echo $interes_m ?></td>
                            <td><?php echo $abonos ?></td>
                            <td><?php echo $subTotal ?></td>
                        </tr>
                    <?php
                            $total += $subTotal;
                            $aux=$iter;
                            $iter=$iter2;
                            $iter2=$aux;
                        }

                        $_POST['valorTotal'] = $total;
                    ?>
                </table>
            </div>

			<input type="hidden" name="oculto" id="oculto" value="1"/>

			<?php
				if(@ $_POST['oculto']=="2")
				{
					
				}
			?>
		</form>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</body>
</html>