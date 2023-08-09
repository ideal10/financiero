<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=uf8");
	require "comun.inc";
	require "funciones.inc";
	require "funcionesSP.inc.php";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
    titlepag();
?>
<!DOCTYPE >
<html lang="en">
	<head>
		<meta charset="UTF-8">
		<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
		<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
		<script type="text/javascript" src="css/programas.js"></script>
		<script>
			function visualizaAcuerdo(codigoAcuerdo)
			{
				location.href="serv-visualizar-acuerdoPago.php?codAcu="+codigoAcuerdo;
			}

			function excel()
			{
				document.form2.action="serv-excel-acuerdoPago.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
				document.form2.action="";
				document.form2.target="";
			}

		</script>

		<?php

			$scrtop = @ $_GET['scrtop'];
			if($scrtop == "") $scrtop=0;
			echo"<script>
					window.onload=function()
					{
						$('#divdet').scrollTop(".$scrtop.")
					}
				</script>";
		?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("serv");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<a href="serv-crear-acuerdos-pago.php" class="mgbt"><img src="imagenes/add.png"/></a>
					<a class="mgbt"><img src="imagenes/guardad.png" title="Guardar"/></a>
					<a href="serv-buscar-acuerdosPago.php" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
					<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onclick="excel()"><img src="imagenes/excel.png" title="Excel" class="mgbt"></a>
					<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
				</td>
			</tr>
		</table>

		<?php
			if(@ $_POST['oculto'] == "")
			{
				$_POST['numres'] = 10;
				$_POST['numpos'] = 0;
				$_POST['nummul'] = 0;
			}

			if(@ $_GET['numpag'] != "")
			{
				if(@ $_POST['oculto'] != 2)
				{
					$_POST['numres'] = $_GET['limreg'];
					$_POST['numpos'] = $_GET['limreg'] * ($_GET['numpag']-1);
					$_POST['nummul'] = $_GET['numpag'] - 1;
				}
			}
			else
			{
				if(@ $_POST['nummul'] == "")
				{
					$_POST['numres'] = 10;
					$_POST['numpos'] = 0;
					$_POST['nummul'] = 0;
				}
			}
		?>

		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
		</div>

		<form name="form2" method="post" action="">

			<input type="hidden" name="numres" id="numres" value="<?php echo @ $_POST['numres'];?>"/>
			<input type="hidden" name="numpos" id="numpos" value="<?php echo @ $_POST['numpos'];?>"/>
			<input type="hidden" name="nummul" id="nummul" value="<?php echo @ $_POST['nummul'];?>"/>
			<input type="hidden" name="oculto" id="oculto" value="1">
			<input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo @ $_POST['cambioestado'];?>">
			<input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo @ $_POST['nocambioestado'];?>">
			<input type="hidden" name="idestado" id="idestado" value="<?php echo @ $_POST['idestado'];?>">

			<table class="inicio">
				<tr>
					<td class="titulos" colspan="10">Buscar acuerdos de pago</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>

				<tr>
				    <td class="tamano01" style='width:4cm;'>Código de usuario o código de acuerdo:</td>
					<td>
                        <input type="search" name="busqueda_codigos" id="busqueda_codigos" value="<?php echo @$_POST['busqueda_codigos'];?>" style='width:100%;height:30px;' onkeydown = "if (event.keyCode == 13){document.getElementById('filtro').click()}";/>
                    </td>

                    <td class="tamano01" style='width:4cm;'>:: Nombre o Documento:</td>
					<td>
                        <input type="search" name="busqueda_suscriptor" id="busqueda_suscriptor" value="<?php echo @$_POST['busqueda_suscriptor'];?>" style='width:100%;height:30px;' onkeydown = "if (event.keyCode == 13){document.getElementById('filtro').click()}";/>
                    </td>

					<td  class="tamano01" >Fecha Inicial: </td>
					<td>
						<input type="search" name="fechaini" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" onDblClick="displayCalendarFor('fc_1198971545');" autocomplete="off" onChange="">
					</td>

					<td class="tamano01" >Fecha Final: </td>
					<td>
						<input type="search" name="fechafin"  id="fc_1198971546" title="DD/MM/YYYY"  value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" onDblClick="displayCalendarFor('fc_1198971546');" autocomplete="off" onChange="">
					</td> 

                    <td style="padding-bottom:0px">
                        <em class="botonflechaverde" id="filtro" onClick="limbusquedas();">Buscar</em>
                    </td>
				</tr> 
			</table>

			<?php
				if ($_POST['busqueda_codigos']!='')
                {
                    $crit1 = "AND concat_ws('',AC.codigo_acuerdo, AC.cod_usuario) LIKE '%".$_POST['busqueda_codigos']."%' ";
                }

				if($_POST['busqueda_suscriptor']!='')
                {
					$crit1 = "AND concat_ws('',AC.nombre_suscriptor, AC.documento) LIKE '%".$_POST['busqueda_suscriptor']."%' ";
				}

				if ($_POST['fechaini'] != "" and $_POST['fechafin'] != "")
				{
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'],$fecha);
					$fechai = $fecha[3]."-".$fecha[2]."-".$fecha[1];

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'],$fecha);
					$fechaf = $fecha[3]."-".$fecha[2]."-".$fecha[1];

					$crit2 = "AND AC.fecha_acuerdo BETWEEN '$fechai' AND '$fechaf'  ";
				}
				else
				{
					if(($_POST['fechaini'] != '' AND $_POST['fechafin'] == '') OR ($_POST['fechaini'] == '' AND $_POST['fechafin'] != ''))
					{
						echo "
							<script>
								Swal.fire({
									icon: 'error',
									title: 'Se deben colocar la fecha inicial y final para usar el filtro'
								})
							</script>
						";
					}
				}

				$cond2 = "";

				if (@ $_POST['numres'] != "-1")
				{
					$cond2 = " LIMIT ".$_POST['numpos'].", ".$_POST['numres']; 
				}

				$sqlr = "SELECT AC.codigo_acuerdo, AC.id_cliente, AC.cod_usuario, AC.documento, AC.nombre_suscriptor, AC.fecha_acuerdo, AC.codigo_factura, AC.valor_factura, AC.valor_abonado, AC.valor_acuerdo, AC.valor_cuota, AC.numero_cuotas, AC.cuotas_liquidadas, AC.estado_acuerdo FROM srv_acuerdo_cab AS AC WHERE AC.codigo_acuerdo != '' $crit1 $crit2 ORDER BY AC.codigo_acuerdo DESC";
				$resp = mysqli_query($linkbd,$sqlr);

				$_POST['numtop'] = mysqli_num_rows($resp);
				$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);

				$sqlr = "SELECT AC.codigo_acuerdo, AC.id_cliente, AC.cod_usuario, AC.documento, AC.nombre_suscriptor, AC.fecha_acuerdo, AC.codigo_factura, AC.valor_factura, AC.valor_abonado, AC.valor_acuerdo, AC.valor_cuota, AC.numero_cuotas, AC.cuotas_liquidadas, AC.estado_acuerdo FROM srv_acuerdo_cab AS AC WHERE AC.codigo_acuerdo != '' $crit1 $crit2 ORDER BY AC.codigo_acuerdo DESC $cond2";
				$resp = mysqli_query($linkbd,$sqlr);
				
				$con = 1;
				
				$numcontrol = $_POST['nummul'] + 1;

				if(($nuncilumnas == $numcontrol) || (@$_POST['numres'] == "-1"))
				{
					$imagenforward = "<img src='imagenes/forward02.png' style='width:17px;cursor:default;'>";
					$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px;cursor:default;' >";
				}
				else 
				{
					$imagenforward = "<img src='imagenes/forward01.png' style='width:17px;cursor:pointer;' title='Siguiente' onClick='numsiguiente()'>";
					$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px;cursor:pointer;' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
				}
				if((@$_POST['numpos'] == 0) || (@$_POST['numres'] == "-1"))
				{
					$imagenback = "<img src='imagenes/back02.png' style='width:17px;cursor:default;'>";
					$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px;cursor:default;'>";
				}
				else
				{
					$imagenback = "<img src='imagenes/back01.png' style='width:17px;cursor:pointer;' title='Anterior' onClick='numanterior();'>";
					$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px;cursor:pointer;' title='Inicio' onClick='saltocol(\"1\")'>";
				}

				$con = 1;
            ?>
                <div class="subpantalla" style="height:60%; width:99.6%; margin-top:0px; overflow-x:hidden">
					<table class='inicio'>
						<tr>
							<td colspan='12' class='titulos'>.: Resultados Busqueda: <label style='float:right;'><img src='imagenes/sema_verdeON.jpg' style='width:16px'/> Acuerdo activo &nbsp;&nbsp;&nbsp;<img src='imagenes/sema_rojoON.jpg' style='width:16px'/> Acuerdo reversado&nbsp;&nbsp;&nbsp;<img src='imagenes/sema_azul1ON.jpg' style='width:16px'/> Acuerdo finalizado&nbsp;&nbsp;&nbsp;</label></td>
							    <td class='submenu'>
                                    <select name='renumres' id='renumres' onChange='cambionum();' style='width:100%' class='centrarSelect'>
                                        <option class='centrarOption' value='10' <?php if (@$_POST['renumres']=='10'){echo 'selected';} ?>>10</option>
                                        <option class='centrarOption' value='20' <?php if (@$_POST['renumres']=='20'){echo 'selected';} ?>>20</option>
                                        <option class='centrarOption' value='30' <?php if (@$_POST['renumres']=='30'){echo 'selected';} ?>>30</option>
                                        <option class='centrarOption' value='50' <?php if (@$_POST['renumres']=='50'){echo 'selected';} ?>>50</option>
                                        <option class='centrarOption' value='100' <?php if (@$_POST['renumres']=='100'){echo 'selected';} ?>>100</option>
                                        <option class='centrarOption' value='-1' <?php if (@$_POST['renumres']=='-1'){echo 'selected';} ?>>Todos</option>
                                    </select>
						        </td>
                            </td>
						</tr>
						<tr>
							<td colspan='12'>Acuerdos encontrados: <?php echo $_POST['numtop'] ?></td>
						</tr>

						<tr class="titulos2" style='text-align:center;'>
							<td style="width: 5%;">Código de acuerdo</td>
							<td>Código de usuario</td>							
							<td>Documento suscriptor</td>
							<td>Nombre suscriptor</td>
							<td style="width: 8%;">Número de factura</td>
							<td>Valor factura</td>							
							<td>Valor abono</td>
							<td>Valor acuerdo</td>
							<td>N° de cuotas</td>
							<td>Valor cuota</td>
							<td>Cuotas facturadas</td>
							<td>Fecha acuerdo</td>
							<td>Estado acuerdo</td>
						</tr>
            <?php
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						$filas = 1;
						
						while ($row = mysqli_fetch_assoc($resp))
						{
							$con2 = $con + $_POST['numpos'];

							switch ($row['estado_acuerdo']) {
								case 'Activo':
									$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
									$coloracti = "#0F0";
									break;

								case 'Reversado':
									$imgsem = "src='imagenes/sema_rojoON.jpg' title='Reversado'";
									$coloracti = "#C00";
									break;

								case 'Finalizado':
									$imgsem = "src='imagenes/sema_azul1ON.jpg' title='Finalizado'";
									$coloracti = "#C00";
									break;

								default:
									# code...
									break;
							}


							echo "
								<input type='hidden' name='codigoAcuerdo[]' value='$row[codigo_acuerdo]'>
								<input type='hidden' name='codigoUsuario[]' value='$row[cod_usuario]'>
								<input type='hidden' name='documento[]' value='$row[documento]'>
								<input type='hidden' name='suscriptor[]' value='$row[nombre_suscriptor]'>
								<input type='hidden' name='numeroFactura[]' value='$row[codigo_factura]'>
								<input type='hidden' name='valorFactura[]' value='$row[valor_factura]'>
								<input type='hidden' name='valorAbono[]' value='$row[valor_abonado]'>
								<input type='hidden' name='valorAcuerdo[]' value='$row[valor_acuerdo]'>
								<input type='hidden' name='numeroCuotas[]' value='$row[numero_cuotas]'>
								<input type='hidden' name='valorCuota[]' value='$row[valor_cuota]'>
								<input type='hidden' name='cuotasLiquidadas[]' value='$row[cuotas_liquidadas]'>
								<input type='hidden' name='fechaAcuerdo[]' value='$row[fecha_acuerdo]'>
								<input type='hidden' name='estadoAcuerdo[]' value='$row[estado_acuerdo]'>
							";
                    ?>
							<tr class='<?php echo $iter ?>' ondblclick="visualizaAcuerdo(<?php echo $row['codigo_acuerdo']; ?>)" style='text-transform:uppercase; <?php echo $estilo ?>; text-align:center;'>
								<td> <?php echo $row['codigo_acuerdo'] ?> </td>
								<td> <?php echo $row['cod_usuario'] ?> </td>
								<td> <?php echo $row['documento'] ?> </td>
								<td> <?php echo $row['nombre_suscriptor'] ?> </td>
								<td> <?php echo $row['codigo_factura'] ?> </td>
								<td> <?php echo "$".number_format($row['valor_factura'],2) ?> </td>
								<td> <?php echo "$".number_format($row['valor_abonado'],2) ?> </td>
								<td> <?php echo "$".number_format($row['valor_acuerdo'],2) ?> </td>
								<td> <?php echo $row['numero_cuotas'] ?> </td>
								<td> <?php echo "$".number_format($row['valor_cuota'],2) ?> </td>
								<td> <?php echo $row['cuotas_liquidadas'] ?> </td>
								<td> <?php echo date('d-m-Y',strtotime($row['fecha_acuerdo'])) ?> </td>
								<td style='text-align:center;'>
                                    <img <?php echo $imgsem ?> style='width:20px'/>
                                </td>
							</tr>
                    <?php
							$con += 1;
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
							$filas++;
						}
                        
						if (@$_POST['numtop'] == 0)
						{
                    ?>
							<table class='inicio'>
								<tr>
									<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la búsqueda<img src='imagenes\alert.png' style='width:25px'></td>
								</tr>
							</table>
                    <?php
						}
						echo"
					</table>

					<table class='inicio'>
						<tr>
							<td style='text-align:center;'>
								<a>$imagensback</a>&nbsp;
								<a>$imagenback</a>&nbsp;&nbsp;";

				if($nuncilumnas <= 9)
				{
					$numfin = $nuncilumnas;
				}
				else
				{
					$numfin = 9;
				}
				for($xx = 1; $xx <= $numfin; $xx++)
				{
					if($numcontrol <= 9)
					{
						$numx = $xx;
					}
					else
					{
						$numx = $xx + ($numcontrol - 9);
					}

					if($numcontrol == $numx)
					{
						echo"<a onClick='saltocol(\"$numx\")'; style='color:#24D915;cursor:pointer;'> $numx </a>";
					}
					else 
					{
						echo"<a onClick='saltocol(\"$numx\")'; style='color:#000000;cursor:pointer;'> $numx </a>";
					}
				}
				echo"			&nbsp;&nbsp;<a>$imagenforward</a>
								&nbsp;<a>$imagensforward</a>
							</td>
						</tr>
					</table>";	
			?>

			<input type="hidden" name="ocules" id="ocules" value="<?php echo @ $_POST['ocules'];?>"/>
			<input type="hidden" name="actdes" id="actdes" value="<?php echo @ $_POST['actdes'];?>"/>
			<input type="hidden" name="numtop" id="numtop" value="<?php echo @ $_POST['numtop'];?>"/>

		</form>

		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>

	</body>
</html>