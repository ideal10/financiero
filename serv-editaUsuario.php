<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	require "funcionesSP.inc.php";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8"); 
	cargarcodigopag($_GET['codpag'],$_SESSION['nivel']);
    date_default_timezone_set("America/Bogota");
	titlepag();
			
?>

<!DOCTYPE >

<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/calendario.js"></script>
        <script type="text/javascript" src="css/programas.js"></script>
		<script type="text/javascript" src="jquery-1.11.0.min.js"></script> 
        
		<script>
			function buscaSuscriptor()
			{
		
			}

			function despliegamodal(estado, modal)
			{
				document.getElementById("bgventanamodal2").style.visibility=estado;

				if(estado == "hidden")
				{
					document.getElementById('ventana2').src="";
				}
				else
				{
					switch (modal) {
						case 'suscriptores':
							document.getElementById('ventana2').src = 'serv-modalSuscriptores.php';
						break;
					
						case 'estratos':
							document.getElementById('ventana2').src = 'serv-modalEstratos.php';
						break;

						case 'barrios':
							document.getElementById('ventana2').src = 'serv-modalBarrios.php';
						break;

						case 'rutas':
							document.getElementById('ventana2').src = 'serv-modalRutas.php';
						break;

						case 'zonas':
							document.getElementById('ventana2').src = 'serv-modalZonas.php';
						break;

						case 'lados':
							document.getElementById('ventana2').src = 'serv-modalLados.php';
						break;

						default:
							break;
					}
				}
			}
        </script>
                
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr>
                <script>barra_imagenes("serv");</script><?php cuadro_titulos();?>
            </tr>

			<tr><?php menu_desplegable("serv");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<a href="" class="mgbt"><img src="imagenes/add.png"/></a>
					<a onclick="guardar();" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>
					<a href="" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
					<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
					<a onClick="iratras(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="mgbt"><img src="imagenes/iratras.png" title="Atrás"></a>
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
                $_POST['codUsuario'] = $_GET['codUsuario'];

				$sqlCliente = "SELECT id, cod_catastral, id_tercero, fecha_creacion, id_estrato, id_barrio, id_ruta, codigo_ruta, id_zona, id_lado FROM srvclientes WHERE cod_usuario = '$_POST[codUsuario]'";
				$rowCliente = mysqli_fetch_row(mysqli_query($linkbd,$sqlCliente));

				$_POST['codCatastral'] = $rowCliente[1];
				$_POST['documentoTercero'] = buscaDocumentoTerceroConId($rowCliente[2]);
				$_POST['nombreTercero'] = buscaNombreTerceroConId($rowCliente[2]);
				$_POST['id_tercero'] = $rowCliente[2];
				$_POST['id_tercero_act'] = $rowCliente[2];
				$_POST['fechaInscripcion'] = date('d/m/Y',strtotime($rowCliente[3]));
				$_POST['direccion'] = encuentraDireccionConIdCliente($rowCliente[0]);
				$_POST['direccion_act'] = encuentraDireccionConIdCliente($rowCliente[0]);
				$_POST['nombreEstrato'] = buscarNombreEstrato($rowCliente[4]);
				$_POST['id_estrato'] = $rowCliente[4];
				$_POST['id_estrato_act'] = $rowCliente[4];
				$_POST['nombreBarrio'] = buscaNombreBarrio($rowCliente[5]);
				$_POST['id_barrio'] = $rowCliente[5];
				$_POST['id_barrio_act'] = $rowCliente[5];
				$_POST['nombreRuta'] = buscaNombreRuta($rowCliente[6]);
				$_POST['id_ruta'] = $rowCliente[6];
				$_POST['id_ruta_act'] = $rowCliente[6];
				$_POST['codigoRuta'] = $rowCliente[7];
				$_POST['codigoRuta_act'] = $rowCliente[7];
				$_POST['nombreZona'] = buscaZona($rowCliente[8]);
				$_POST['id_zona'] = $rowCliente[8];
				$_POST['id_zona_act'] = $rowCliente[8];
				$_POST['nombreLado'] = buscaLado($rowCliente[9]);
				$_POST['id_lado'] = $rowCliente[9];
				$_POST['id_lado_act'] = $rowCliente[9];
            ?>

			<div class="container">
				<div class="subpantalla" style="height:80%; width:50%; overflow:hidden; float:left;">
					<table class="inicio grande">
						<tr>
							<td class="titulos" colspan="4">.: Editar Usuario</td>
						</tr>

						<tr>
							<td class="tamano01" style="width: 10%;">Código Usuario:</td> 
							<td>
								<input type="text" name='codUsuario' id='codUsuario' value="<?php echo @$_POST['codUsuario'];?>" style="text-align:center;"/>
							</td>

							<td class="tamano01" style="width: 10%;">Código Catastral:</td>
							<td style="width: 25%;">
								<input type="text" name="codCastastral" id="codCastastral" value="<?php echo @ $_POST['codCastastral'];?>" style="text-align: center;"/>
							</td>
						</tr>

						<tr>
							<td class="tamano01">Suscriptor:</td>

							<td style="width:15%;">
								<input type="text" name="documentoTercero" id="documentoTercero" ondblclick="despliegamodal('visible', 'suscriptores')" value="<?php echo @$_POST['documentoTercero']?>" style="text-align:center" class="colordobleclik" readonly/>
								<input type="hidden" name="id_tercero" id="id_tercero" value="<?php echo $_POST['id_tercero'] ?>">
								<input type="hidden" name="id_tercero_act" id="id_tercero_act" value="<?php echo $_POST['id_tercero_act'] ?>">
							</td>

							<td colspan="2">
								<?php
									if($_POST['nombreTercero'] == ""){$editer = " class='icobut1' src='imagenes/usereditd.png'";}
									else{$editer = " class='icobut' src='imagenes/useredit.png' onClick=\"mypop=window.open('serv-tercerosEditar	.php?idter=".$_POST['id_tercero']."','','');mypop.focus();\"";}
								?>

								<input type="text" name="nombreTercero" id="nombreTercero" value="<?php echo @$_POST['nombreTercero']?>" style="width:75%;" readonly />
								<img <?php echo $editer; ?> title="Editar Tercero" />

								
							</td>
						</tr>

						<tr>
							<td class="tamano01" style="width:5%;">Fecha Inscripción:</td>
							<td style="width:15%;">
								<input type="text" name="fechaInscripcion" id="fechaInscripcion" value="<?php echo @ $_POST['fechaInscripcion']?>" style="text-align:center" readonly />
							</td>

							<td class="tamano01">Dirección:</td>
							<td>
								<input type="text" name="direccion" id="direccion" value="<?php echo @$_POST['direccion']?>" />	
								<input type="hidden" name="direccion_act" id="direccion_act" value="<?php echo $_POST['direccion_act'] ?>">
							</td>
						</tr>

						<tr>
							<td class="tamano01">Estrato:</td>
							<td>
								<input type="text" name='nombreEstrato' id='nombreEstrato' value="<?php echo $_POST['nombreEstrato']?>" ondblclick="despliegamodal('visible', 'estratos')" style="text-align:center;" class="colordobleclik" readonly/>
								<input type="hidden" name='id_estrato' id='id_estrato' value="<?php echo $_POST['id_estrato']?>"/>
								<input type="hidden" name="id_estrato_act" id="id_estrato_act" value="<?php echo $_POST['id_estrato_act'] ?>"/>
							</td>

							<td class="tamano01" style="width:3cm;">Barrio:</td>
							<td>
								<input type="text" name="nombreBarrio" id="nombreBarrio" value="<?php echo $_POST['nombreBarrio']?>" ondblclick="despliegamodal('visible', 'barrios')" style="text-align:center;" class="colordobleclik" readonly/>
								<input type="hidden" name="id_barrio" id="id_barrio" value="<?php echo @ $_POST['id_barrio']?>"/>
								<input type="hidden" name="id_barrio_act" id="id_barrio_act" value="<?php echo @ $_POST['id_barrio_act']?>"/>
							</td>
						</tr>

						<tr>
							<td class="tamano01">Ruta:</td>
							<td>
								<input type="text" name="nombreRuta" id="nombreRuta" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['nombreRuta']?>" ondblclick="despliegamodal('visible', 'rutas')" style="text-align:center;" class="colordobleclik" readonly/>
								<input type="hidden" name="id_ruta" id="id_ruta" value="<?php echo $_POST['id_ruta']?>"/>
								<input type="hidden" name="id_ruta_act" id="id_ruta_act" value="<?php echo $_POST['id_ruta_act'] ?>"/>
							</td>

							<td class="tamano01">Código Ruta:</td>
							<td>
								<input type="text" name="codigoRuta" id="codigoRuta" value="<?php echo @$_POST['codigoRuta'] ?>" style="text-align:center;"/>
								<input type="hidden" name="codigoRuta_act" id="codigoRuta_act" value="<?php echo $_POST['codigoRuta_act'] ?>"/>
							</td>
						</tr>

						<tr>
							<td class="tamano01">Zona:</td>
							<td>
								<input type="text" name="nombreZona" id="nombreZona" value="<?php echo $_POST['nombreZona']?>" ondblclick="despliegamodal('visible', 'zonas')" style="text-align:center;" class="colordobleclik" readonly>
								<input type="hidden" name="id_zona" id="id_zona" value="<?php echo $_POST['id_zona']?>">
								<input type="hidden" name="id_zona_act" id="id_zona_act" value="<?php echo $_POST['id_zona_act'] ?>">
							</td>

							<td class="tamano01">Lado:</td>
							<td>
								<input type="text" name="nombreLado" id="nombreLado" value="<?php echo $_POST['nombreLado']?>" ondblclick="despliegamodal('visible', 'lados')" style="text-align:center;" class="colordobleclik" readonly>
								<input type="hidden" name="id_lado" id="id_lado" value="<?php echo $_POST['id_lado']?>">
								<input type="hidden" name="id_lado_act" id="id_lado_act" value="<?php echo $_POST['id_lado_act'] ?>">
							</td>
						</tr>
					</table>
				</div>

				<div class="subpantalla" style="height:80%; width:50%; overflow:hidden; float:left;">
				</div>

			</div>
			
			<div id="bgventanamodal2">
				<div id="ventanamodal2">
					<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
				</div>
			</div>

        </form>                          
    </body>   
</html>
