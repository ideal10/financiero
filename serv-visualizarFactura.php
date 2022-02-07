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
            function despliegamodalm(_valor,_tip,mensa,pregunta)
            {
                document.getElementById("bgventanamodalm").style.visibility=_valor;

                if(_valor=="hidden")
                {
                    document.getElementById('ventanam').src="";
                }
                else
                {
                    switch(_tip)
                    {
                        case "1":	document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
                        case "2":	document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
                        case "3":	document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
                        case "4":	document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;	
                    }
                }
            }

			function iratras(scrtop, numpag, limreg, filtro)
			{
				var idcta = document.getElementById('codigoFactura').value;
				location.href="serv-buscarLiquidacion.php?idcta="+idcta+"&scrtop="+scrtop+"&numpag="+numpag+"&limreg="+limreg+ "&filtro="+filtro;
			}

            function reversar()
            {
                var estado = document.getElementById('estado').value;
                var numeroFactura = document.getElementById('codigoFactura').value;
                var corte = document.getElementById('codigoCorte').value;

                if(estado == 'Pago Pendiente')
                {
                    location.href="serv-reversarFactura.php?cd="+numeroFactura+'&corte='+corte;
                }
                else
                {
                    despliegamodalm('visible','2','No se puede realizar reversion a esta factura');
                }
                
            }
		</script>

		<?php titlepag();?>

	</head>

	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<?php
			$numpag=@ $_GET['numpag'];
			$limreg=@ $_GET['limreg'];
			$scrtop=26*$totreg;
		?>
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
					<a onClick="iratras(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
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
				if(@$_POST['oculto'] == "")
				{
					$sqlCorte = "SELECT numero_corte,fecha_inicial,fecha_final,fecha_limite_pago,fecha_impresion,servicio FROM srvcortes WHERE numero_corte = '".$_GET['corte']."' ";
                    $resCorte = mysqli_query($linkbd,$sqlCorte);
                    $rowCorte = mysqli_fetch_row($resCorte);

                    $sqlCorteDetalles = "SELECT id_cliente,numero_facturacion,estado_pago FROM srvcortes_detalle WHERE id_corte = '".$_GET['corte']."' AND numero_facturacion = '".$_GET['idban']."' ";
                    $resCorteDetalles = mysqli_query($linkbd,$sqlCorteDetalles);
                    $rowCorteDetalles = mysqli_fetch_row($resCorteDetalles);

                    $sqlCliente = "SELECT id_tercero,cod_usuario,cod_catastral,id_barrio,id_estrato,id_vereda FROM srvclientes WHERE id = '$rowCorteDetalles[0]' ";
                    $resCliente = mysqli_query($linkbd,$sqlCliente);
                    $rowCliente = mysqli_fetch_row($resCliente);

                    $sqlDireccion = "SELECT direccion FROM srvdireccion_cliente WHERE id_cliente = '$rowCorteDetalles[0]' ";
                    $resDireccion = mysqli_query($linkbd,$sqlDireccion);
                    $rowDireccion = mysqli_fetch_row($resDireccion);

                    $sqlTercero = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                    $resTercero = mysqli_query($linkbd,$sqlTercero);
                    $rowTercero = mysqli_fetch_row($resTercero);

                    $nombreCompleto = encuentraNombreTerceroConIdCliente($rowCorteDetalles[0]);

                    $sqlBarrio = "SELECT nombre FROM srvbarrios WHERE id = '$rowCliente[3]' ";
                    $resBarrio = mysqli_query($linkbd,$sqlBarrio);
                    $rowBarrio = mysqli_fetch_row($resBarrio);
                    
                    if($rowBarrio[0] == '')
                    {
                        $sqlBarrio = "SELECT nombre FROM srvveredas WHERE id = '$rowCliente[5]' ";
                        $resBarrio = mysqli_query($linkbd,$sqlBarrio);
                        $rowBarrio = mysqli_fetch_row($resBarrio);
                    }

                    $sqlEstrato = "SELECT descripcion,uso FROM srvestratos WHERE id = '$rowCliente[4]' ";
                    $resEstrato = mysqli_query($linkbd,$sqlEstrato);
                    $rowEstrato = mysqli_fetch_row($resEstrato);

                    $sqlUsoDeSuelo = "SELECT nombre FROM srvusosdesuelo WHERE id = '$rowEstrato[1]' ";
                    $resUsoDeSuelo = mysqli_query($linkbd,$sqlUsoDeSuelo);
                    $rowUsoDeSuelo = mysqli_fetch_row($resUsoDeSuelo);

                    //Validacion de estado de pago
                    switch ($rowCorteDetalles[2]) 
                    {
                        case 'S': 	$estado="Pago Pendiente";
                                    $color = "text-align:center; height:30px; background: #F2FA49";
                                    break;
                        case 'P':	$estado="Pago Realizado";
                                    $color = "text-align:center; height:30px; background: #8FFF4B";
                                    break;
                        case 'V':	$estado="Pago Vencido";
                                    $color = "text-align:center; height:30px; background: #FA4949";
                                    break;
                        case 'R':	$estado="Factura Reversada";
                                    $color = "text-align:center; height:30px; background: #ACACAC";
                                    break;
                        case 'A':	$estado="Acuero de Pago";
                                    $color = "text-align:center; height:30px; background: #137ED8";
                                    break;
                        case 'AB':	$estado="Abono";
                                    $color = "text-align:center; height:30px; background: #F2FA49";
                        break;
                        default:	$estado="";
                    }

                    //Variables para guardar en detalles facturacion
                    $saldos = array();
                    $abonos = array();

                    $sqlAsignacionServicios = "SELECT id_servicio FROM srvasignacion_servicio WHERE id_clientes = '$rowCorteDetalles[0]' AND estado = 'S' ";
                    $resAsignacionServicios = mysqli_query($linkbd,$sqlAsignacionServicios);
                    while($rowAsignacionServicios = mysqli_fetch_row($resAsignacionServicios))
                    {
                        $sqlServicios = "SELECT nombre FROM srvservicios WHERE id = '$rowAsignacionServicios[0]' ";
                        $resServicios = mysqli_query($linkbd,$sqlServicios);
                        $rowServicios = mysqli_fetch_row($resServicios);

                        $cargoFijo = buscaValorDetalles($rowCorteDetalles[1], 1, $rowAsignacionServicios[0]); 
                        $consumo = buscaValorDetalles($rowCorteDetalles[1], 2, $rowAsignacionServicios[0]); 
                        $subsidioCargoFijo = buscaValorDetalles($rowCorteDetalles[1], 3, $rowAsignacionServicios[0]); 
                        $subsidioConsumo = buscaValorDetalles($rowCorteDetalles[1], 4, $rowAsignacionServicios[0]); 
                        $contribucion = buscaValorDetalles($rowCorteDetalles[1], 5, $rowAsignacionServicios[0]); 
                        $exoneracion = buscaValorDetalles($rowCorteDetalles[1], 6, $rowAsignacionServicios[0]); 
                        $acuerdoPago = buscaValorDetalles($rowCorteDetalles[1], 7, $rowAsignacionServicios[0]); 
                        $saldoVencido = buscaValorDetalles($rowCorteDetalles[1], 8, $rowAsignacionServicios[0]); 
                        $abonos = buscaValorDetalles($rowCorteDetalles[1], 14, $rowAsignacionServicios[0]); 
                        $saldoEnContra = buscaValorDetalles($rowCorteDetalles[1], 10, $rowAsignacionServicios[0]); 
                        $interesMora = buscaValorDetalles($rowCorteDetalles[1], 11, $rowAsignacionServicios[0]); 
                        $otrosCobros = buscaValorDetalles($rowCorteDetalles[1], 13, $rowAsignacionServicios[0]); 

                        $sqltotal = "SELECT SUM(credito), SUM(debito) FROM srvdetalles_facturacion WHERE numero_facturacion = $rowCorteDetalles[1] AND id_servicio = $rowAsignacionServicios[0]";
                        $restotal = mysqli_query($linkbd,$sqltotal);
                        $rowtotal = mysqli_fetch_row($restotal);

                        $total = $rowtotal[0] - $rowtotal[1];
                        

                        $subtotal = $cargoFijo + $consumo + $contribucion - $subsidioCargoFijo - $subsidioConsumo - $exoneracion;

                        $_POST['codigoServicio'][]    = $rowAsignacionServicios[0];
                        $_POST['nombreServicio'][]    = $rowServicios[0];
                        $_POST['cargoFijo'][]         = $cargoFijo;
                        $_POST['consumo'][]           = $consumo;
                        $_POST['subsidioCargoFijo'][] = $subsidioCargoFijo;
                        $_POST['subsidioConsumo'][]   = $subsidioConsumo;
                        $_POST['contribucion'][]      = $contribucion;
                        $_POST['exoneracion'][]       = $exoneracion;
                        $_POST['acuerdoPago'][]       = $acuerdoPago;
                        $_POST['saldoVencido'][]      = $saldoVencido;
                        $_POST['abonos'][]            = $abonos;
                        $_POST['saldoEnContra'][]     = $saldoEnContra;
                        $_POST['interesMora'][]       = $interesMora;
                        $_POST['otrosCobros'][]       = $otrosCobros;
                        $_POST['subtotal'][]          = $subtotal;
                        $_POST['valorServicio'][]     = $total;
                        

                        $_POST['totalCargoFijo']         = $_POST['totalCargoFijo'] + $cargoFijo;
                        $_POST['totalConsumo']           = $_POST['totalConsumo'] + $consumo;
                        $_POST['totalSubsidioCargoFijo'] = $_POST['totalSubsidioCargoFijo'] + $subsidioCargoFijo;
                        $_POST['totalSubsidioConsumo']   = $_POST['totalSubsidioConsumo'] + $subsidioConsumo;
                        $_POST['totalContribucion']      = $_POST['totalContribucion'] + $contribucion;
                        $_POST['totalExoneracion']       = $_POST['totalExoneracion'] + $exoneracion;
                        $_POST['totalAcuerdoPago']       = $_POST['totalAcuerdoPago'] + $acuerdoPago;
                        $_POST['totalSaldoVencido']      = $_POST['totalSaldoVencido'] + $saldoVencido;
                        $_POST['totalAbonos']            = $_POST['totalAbonos'] + $abonos;
                        $_POST['totalEnContra']          = $_POST['totalEnContra'] + $saldoEnContra;
                        $_POST['totalInteresMora']       = $_POST['totalInteresMora'] + $interesMora;
                        $_POST['totalOtrosCobros']       = $_POST['totalOtrosCobros'] + $otrosCobros;
                        $_POST['totalSubTotal']          = $_POST['totalSubTotal'] + $subtotal;
                        $_POST['totalValorServicio']     = $_POST['totalValorServicio'] + $total;
                    }
                                        
                    $_POST['totalValorServicio'] = ($_POST['totalValorServicio'] / 100);
                    $_POST['totalValorServicio'] = ceil($_POST['totalValorServicio']);
                    $_POST['totalValorServicio'] = $_POST['totalValorServicio'] * 100;
                    $_POST['valor_factura'] = number_format($_POST['totalValorServicio'],2,',','.');
                    //Llenado información General de Factura

                    $_POST['codigoFactura']  = $rowCorteDetalles[1];
                    $_POST['fechaImpresion'] = $rowCorte[4];
                    $_POST['codigoCorte']    = $rowCorte[0];
                    $_POST['estado']         = $estado;
                    $_POST['codigoUsuario']  = $rowCliente[1];
                    $_POST['fechaInicial']   = $rowCorte[1];
                    $_POST['fechaFinal']     = $rowCorte[2];


                    //Llenado informacion General Usuario
                    $_POST['documentoUsuario'] = $rowTercero[0];
                    $_POST['nombre'] = $nombreCompleto;
                    $_POST['codigoCatastral'] = $rowCliente[2];
                    $_POST['barrio'] = $rowBarrio[0];
                    $_POST['usoDeSuelo'] = $rowUsoDeSuelo[0];
                    $_POST['estrato'] = $rowEstrato[0];
                    $_POST['direccion'] = $rowDireccion[0];
				}
			?>
            <div>
                <table class="inicio grande">
                    <tr>
                        <td class="titulos" colspan="9">.: Informaci&oacute;n General de Factura</td>

                        <td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
                    </tr>
                    
                    <tr>
                        <td class="tamano01" style="width:3cm;">C&oacute;digo de Factura</td>
                        <td style="width: 15%;">
                            <input type="text" name="codigoFactura" id="codigoFactura" style="text-align:center;height:30px;" value="<?php echo @ $_POST['codigoFactura'];?>"  readonly/>
                        </td>

                        <td class="tamano01" style="width:3cm;">Fecha de Impresi&oacute;n</td>
                        <td style="width: 15%;">
                            <input type="date" name="fechaImpresion" style="text-align:center;height:30px;" value="<?php echo @$_POST['fechaImpresion']; ?>" readonly/>
                        </td>

                        <td class="tamano01" style="text-align:center;width:3cm;">N&deg; Corte</td>
                        <td style="width: 15%;">
                            <input type="text" name="codigoCorte" id="codigoCorte" style="text-align:center;height:30px;" value="<?php echo @ $_POST['codigoCorte'];?>"  readonly/>
                        </td>

                        <td class="tamano01" style="text-align:center;width:3cm;">Estado</td>
                        <td style="width: 15%;">
                            <input type="text" name="estado" id="estado" style="<?php echo $color ?>" value="<?php echo @ $_POST['estado'];?>"  readonly/>
                        </td>
                    </tr>

                    <tr>
                        <td class="tamano01" style="width:3cm;">C&oacute;digo Usuario</td>

                        <td style="width: 15%;">
                            <input type="text" name="codigoUsuario" style="text-align:center;height:30px;" value="<?php echo @ $_POST['codigoUsuario'];?>" readonly/>
                        </td>

                        <td class="tamano01" style="width:3cm;">Fecha Inicial de Corte</td>

                        <td style="width: 15%;">
                            <input type="date" name="fechaInicial" style="text-align:center;height:30px;" value="<?php echo @$_POST['fechaInicial']; ?>" readonly/> 
                        </td>

                        <td class="tamano01" style="width:3cm;">Fecha Final de Corte</td>

                        <td style="width: 15%;">
                            <input type="date" name="fechaFinal" style="text-align:center;height:30px;" value="<?php echo @$_POST['fechaFinal']; ?>" readonly/> 
                        </td>
                    </tr>
                </table>
            </div>
            
            <div>
                <table class="inicio ancho">
                    <tr>
                        <td class="titulos" colspan="6">.: Informaci&oacute;n General Usuario</td>
                    </tr>
                    
                    <tr>
                        <td class="tamano01" style="width:3.5cm;">Documento Usuario</td>

                        <td style="width:13%;">
                            <input type="text" name="documentoUsuario" style="text-align:center; height:30px;" value="<?php echo @ $_POST['documentoUsuario'];?>"  readonly/>
                        </td>

                        <td class="tamano01" style="text-align:center;width:3.5cm;">Nombre</td>

                        <td colspan="3">
                            <input type="text" name="nombre" style="width:90%;height:30px;" value="<?php echo @ $_POST['nombre'];?>" readonly/>
                        </td>
                    </tr>

                    <tr>
                        <td class="tamano01">C&oacute;odigo Catastral</td>

                        <td>
                            <input type="text" name="codigoCatastral" style="text-align:center;height:30px;" value="<?php echo @ $_POST['codigoCatastral'];?>" readonly/>
                        </td>

                        <td class="tamano01" style="text-align:center;width:3.5cm;">Uso</td>

                        <td style="width:11.5%;">
                            <input type="text" name="usoDeSuelo" style="text-align:center;width:90%;height:30px;" value="<?php echo @ $_POST['usoDeSuelo'];?>" readonly/>
                        </td>

                        <td class="tamano01" style="text-align:center;width:3.5cm;">Sitio de Residencia:</td>

                        <td >
                            <input type="text" name="barrio" style="text-align:center;width:98%;height:30px;" value="<?php echo @ $_POST['barrio'];?>" readonly/>
                        </td>
                    </tr>
                    
                    <tr>
                        <td class="tamano01" style="width: 3cm;">Valor a Pagar</td>

                        <td>
                            <input type="text" name="valor_factura" id="valor_factura" value="<?php echo @$_POST['valor_factura'] ?>" style="text-align: center;" readonly>
                        </td>

                        <td class="tamano01" style="text-align:center;width:3.5cm;">Estrato</td>

                        <td style="width:13%;">
                            <input type="text" name="estrato" style="text-align:center;width:93%;height:30px;" value="<?php echo @ $_POST['estrato'];?>"  readonly/>
                        </td>

                        <td class="tamano01" style="text-align:center;width:3.5cm;">Direcci&oacute;n</td>

                        <td colspan="">
                            <input type="text" name="direccion" style="width:98%;height:30px;" value="<?php echo @ $_POST['direccion'];?>" readonly/>
                        </td>
                    </tr>

                    <tr>
                        <?php
                        if($_POST['estado'] == 'Factura Reversada')
                        {
                            $sql = "SELECT motivo,fecha FROM srvreversion_factura WHERE factura_origen = '$_POST[codigoFactura]'";
                            $res = mysqli_query($linkbd,$sql);
                            $row = mysqli_fetch_row($res);
                            $_POST['motivo'] = $row[0];
                            $_POST['fecha_reversion'] = $row[1];
                        ?>
                            <td class="tamano01">Fecha Reversi&oacute;n</td>

                            <td>
                                <input type="text" name="fecha_reversion" id="fecha_reversion" value="<?php echo $_POST['fecha_reversion'] ?>" style="width: 98%; height: 30px; text-align:center;" readonly/>
                            </td>

                            <td class="tamano01" style="width: 3cm; text-align:center;">Motivo:</td>

                            <td colspan="3">
                                <input type="text" id="motivo" name="motivo" value="<?php echo $_POST['motivo'] ?>" style="width: 98%;" readonly>
                            </td>


                        <?php
                        }
                        ?>    
                    </tr>
                </table>
            </div>

            <div class="subpantalla" style="height: 40%;">
                <table class="inicio">
                    <tr><td class="titulos" colspan="17">.: Informaci&oacute;n Servicios</td></tr>

                    <tr class="titulos2">
                        <td style="text-align:center;">Código Servicio</td>
                        <td style="text-align:center;">Servicio</td>
                        <td style="text-align:center;">Cargo Fijo</td>
                        <td style="text-align:center;">Consumo</td>
                        <td style="text-align:center;">Subsidio Cargo Fijo</td>
                        <td style="text-align:center;">Subsidio Consumo</td>
                        <td style="text-align:center;">Contribución</td>
                        <td style="text-align:center;">Exoneración</td>
                        <td style="text-align:center;">Acuerdos de pago</td>
                        <td style="text-align:center;">Saldo Vencido</td>
                        <td style="text-align:center;">Abonos</td>
                        <td style="text-align:center;">Saldo inicial en contra</td>
                        <td style="text-align:center;">Interes moratorio</td>
                        <td style="text-align:center;">Otros Cobros</td>
                        <td style="text-align:center;">Valor total Corte</td>
                        <td style="text-align:center;">Valor total Servicio</td>
                    </tr>

                    <?php
                    for ($x=0;$x< count($_POST['codigoServicio']);$x++)
                    {
                        echo "
                            <tr class='saludo1a'>
                                <td class='' style='text-align:center;width:3%;height:30px;'>".$_POST['codigoServicio'][$x]."</td>
                                <td class='' style='text-align:center;width:10%;'>".$_POST['nombreServicio'][$x]."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['cargoFijo'][$x],2,',','.')."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['consumo'][$x],2,',','.')."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['subsidioCargoFijo'][$x],2,',','.')."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['subsidioConsumo'][$x],2,',','.')."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['contribucion'][$x],2,',','.')."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['exoneracion'][$x],2,',','.')."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['acuerdoPago'][$x],2,',','.')."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['saldoVencido'][$x],2,',','.')."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['abonos'][$x],2,',','.')."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['saldoEnContra'][$x],2,',','.')."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['interesMora'][$x],2,',','.')."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['otrosCobros'][$x],2,',','.')."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['subtotal'][$x],2,',','.')."</td>
                                <td class='' style='text-align:center;width:5%;'>".number_format($_POST['valorServicio'][$x],2,',','.')."</td>
                            </tr>";
                    }
                
                    echo "
                    <tr class='titulos2' style='height: 30px;'>
                        <td style='text-align:center;' colspan='2'>Total Factura:</td>
                        <td style='text-align:center;'>".number_format($_POST['totalCargoFijo'],2,',','.')."</td>
                        <td style='text-align:center;'>".number_format($_POST['totalConsumo'],2,',','.')."</td>
                        <td style='text-align:center;'>".number_format($_POST['totalSubsidioCargoFijo'],2,',','.')."</td>
                        <td style='text-align:center;'>".number_format($_POST['totalSubsidioConsumo'],2,',','.')."</td>
                        <td style='text-align:center;'>".number_format($_POST['totalContribucion'],2,',','.')."</td>
                        <td style='text-align:center;'>".number_format($_POST['totalExoneracion'],2,',','.')."</td>
                        <td style='text-align:center;'>".number_format($_POST['totalAcuerdoPago'],2,',','.')."</td>
                        <td style='text-align:center;'>".number_format($_POST['totalSaldoVencido'],2,',','.')."</td>
                        <td style='text-align:center;'>".number_format($_POST['totalAbonos'],2,',','.')."</td>
                        <td style='text-align:center;'>".number_format($_POST['totalEnContra'],2,',','.')."</td>
                        <td style='text-align:center;'>".number_format($_POST['totalInteresMora'],2,',','.')."</td>
                        <td style='text-align:center;'>".number_format($_POST['totalOtrosCobros'],2,',','.')."</td>
                        <td style='text-align:center;'>".number_format($_POST['totalSubTotal'],2,',','.')."</td>
                        <td style='text-align:center;'>".number_format($_POST['totalValorServicio'],2,',','.')."</td>
                    </tr>";    
                ?>
                </table>
            </div>

			<input type="hidden" name="maximo" id="maximo" value="<?php echo @ $_POST['maximo']?>"/>
			<input type="hidden" name="minimo" id="minimo" value="<?php echo @ $_POST['minimo']?>"/>
			<input type="hidden" name="bc" id="bc" value=""/>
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