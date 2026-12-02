<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Planeacion estrategica</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ContenidoMirar').innerHTML = ""
			}
		}

		function actulizar(idfecha, idlinea) {
			despliegamodal2("hidden");
			var winat = "actualizar";
			var pagaux = 'plan-agendaevento.php?modo=editar&fecha=' + idfecha + '&' + 'horaini=' + idlinea;
			document.getElementById('ContenidoMirar').innerHTML = '<div id="bgventanamodal2"><div id="ventanamodal2"><IFRAME  src="' + pagaux + '" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME></div></div>';
			despliegamodal2('visible');
		}

		function mirar_men(fechaid, horaid) {
			var winat = "alertan";
			var pagaux = 'plan-agendaevento.php?modo=ver&fecha=' + fechaid + '&' + 'horaini=' + horaid;
			document.getElementById('ContenidoMirar').innerHTML = '<div id="bgventanamodal2"><div id="ventanamodal2"><IFRAME  src="' + pagaux + '" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME></div></div>';
			despliegamodal2('visible');
		}

		function cancelar_men(fechaid, horaid) {
			if (confirm("Desea marcar como Cumplido este Evento")) {
				document.getElementById('fechaid').value = fechaid;
				document.getElementById('horaid').value = horaid;
				document.getElementById('ocumod').value = "1";
				document.form2.submit();
			}
		}

		function eliminar_men(fechaid, horaid) {
			if (confirm("Desea Eliminar este evento")) {
				document.getElementById('fechaid').value = fechaid;
				document.getElementById('horaid').value = horaid;
				document.getElementById('ocumod').value = "2";
				document.form2.submit();
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'plan']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'plan']); ?>
	<span id="ContenidoMirar"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="mypop=window.open('plan-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form1" method="post" action="plan-agendalertas.php">
		<input name="oculto" type="hidden" value="1">
		<input name="fechaid" id="fechaid" type="hidden" value="<?php echo $_POST['fechaid'] ?>">
		<input name="horaid" id="horaid" type="hidden" value="<?php echo $_POST['horaid'] ?>">
		<input name="ocumod" id="ocumod" type="hidden" value="<?php echo $_POST['ocumod'] ?>">
		<div class="subpantallac5" style="height:76%; overflow-x:hidden;">
			<?php
			if ($_POST['ocumod'] == '1') {
				$linkbd = conectar_v7();
				$sqlr = "UPDATE agenda SET estado='C' WHERE fechaevento='$_POST[fechaid]' AND horainicial='$_POST[horaid]' AND usrecibe= '$_SESSION[cedulausu]' ";
				mysqli_query($linkbd, $sqlr);
			?><script>
					alert("El Evento se Marco como Cumplido ");
					document.form2.ocumod.value = "0";
				</script><?php
						}
						if ($_POST['ocumod'] == '2') {
							$linkbd = conectar_v7();
							$sqlr = "DELETE FROM agenda WHERE fechaevento='$_POST[fechaid]' AND horainicial='$_POST[horaid]' AND usrecibe= '$_SESSION[cedulausu]' ";
							mysqli_query($linkbd, $sqlr);
							?><script>
					alert("Se Elimino el El Evento");
					document.form2.ocumod.value = "0";
				</script><?php
						}
						//if($_POST[oculto])
						{
							$linkbd = conectar_v7();


							if ($_POST['documento'] != "")
								$crit2 = " AND cgd.codigospid LIKE '%$_POST[documento]%' ";
							$sqlrx = "SELECT fechaevento,horainicial FROM alertaseventos WHERE usuario='$_SESSION[cedulausu]' ";
							$resx = mysqli_query($linkbd, $sqlrx);
							$ntr = $resx instanceof \mysqli_result ? mysqli_num_rows($resx) : null;
							$iter = 'saludo1';
							$iter2 = 'saludo2';
							$nresul = buscaresponsable($_SESSION['cedulausu']);
							$con = 1;
							echo '
				<table class="inicio">        
                	<tr>
                    	<td class="titulos" colspan="15">::Lista de Alertas de Eventos Para: ' . $nresul . '</td>
                    </tr>
					<tr>
						<td colspan="15">Encontrados:' . $ntr . '</td>
					</tr>
                    <tr>
                        <td class="titulos2" style="width:4%" rowspan="2">Item</td>
                        <td class="titulos2" style="width:8%" rowspan="2">Fecha Evento</td>
						<td class="titulos2" style="width:10%" colspan="2" align="middle">Hora Evento</td>
                        <td class="titulos2" style="width:20%" rowspan="2">Nombre Evento</td>
                        <td class="titulos2" style="width:25%"rowspan="2">Descripci&oacute;n</td>
						<td class="titulos2" rowspan="2" colspan="2">Prioridad</td>
						<td class="titulos2" colspan="2" align="middle">Recordar Desde</td>
						<td class="titulos2" colspan="2" align="middle">Frecuencia</td>
						<td class="titulos2" style="width:4%" rowspan="2" align="middle">Mirar</td>
						<td class="titulos2" style="width:4%" rowspan="2" align="middle">Marcar Cumplido</td>
						<td class="titulos2" style="width:4%" rowspan="2" align="middle">Eliminar</td>
                     </tr>
					 <tr>
						<td class="titulos2" style="width:5%">Inicial</td>
						<td class="titulos2" style="width:5%">Final</td>
						<td class="titulos2">Meses</td>
						<td class="titulos2">Dias</td>
						<td class="titulos2">Horas</td>
						<td class="titulos2">Minutos</td>
					</tr>';
							while ($rowx = $resx instanceof \mysqli_result ? mysqli_fetch_row($resx) : null) {
								$sqlry = "SELECT fechaevento,horainicial,horafinal,evento,descripcion,prioridad,tiempoalerta,frecuencia FROM agenda WHERE usrecibe='$_SESSION[cedulausu]' AND fechaevento='$rowx[0]' AND horainicial='$rowx[1]'";
								$resy = mysqli_query($linkbd, $sqlry);
								$rowy = $resy instanceof \mysqli_result ? mysqli_fetch_row($resy) : null;
								$desde = explode(":", $rowy[6]);
								$frecuencia = explode(":", $rowy[7]);
								$sqlr2 = "SELECT descripcion_valor FROM dominios WHERE nombre_dominio='TIPO_EVENTO_AG' AND valor_inicial='" . $rowy[3] . "'";
								$res2 = mysqli_query($linkbd, $sqlr2);
								$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
								$sqlr3 = "SELECT descripcion_valor,valor_final FROM dominios WHERE nombre_dominio='PRIORIDAD_EVENTOS_AG' AND valor_inicial='" . $rowy[5] . "'";
								$res3 = mysqli_query($linkbd, $sqlr3);
								$row3 = $res3 instanceof \mysqli_result ? mysqli_fetch_row($res3) : null;
								echo '
				<tr class="' . $iter . '" >
					<td >' . $con . '</td>
					<td>' . $rowy[0] . '</td>
					<td>' . $rowy[1] . '</td>
					<td>' . $rowy[2] . '</td>
					<td>' . $row2[0] . '</td>
					<td>' . $rowy[4] . '</td>
					<td>' . $row3[0] . '</td>
					<td bgcolor="' . $row3[1] . '">&nbsp;&nbsp;</td>
					<td align="middle">' . $desde[0] . '</td>
					<td align="middle">' . $desde[1] . '</td>
					<td align="middle">' . $frecuencia[0] . '</td>
					<td align="middle">' . $frecuencia[1] . '</td>
					<td align="middle"><a href="#"><img src="imagenes/buscarep.png" onClick="mirar_men(\'' . $rowx[0] . '\',\'' . $rowx[1] . '\');"/></a></td>
					<td align="middle"><a href="#"><img src="imagenes/confirm.png" onClick="cancelar_men(\'' . $rowx[0] . '\',\'' . $rowx[1] . '\');"></a></td>
					<td align="middle"><a href="#"><img src="imagenes/del.png" onClick="eliminar_men(\'' . $rowx[0] . '\',\'' . $rowx[1] . '\');"></a></td>
				</tr>';
								$con++;
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
						}
						echo '</table>';
							?>
		</div>

	</form>

	</div>
	</div>
</body>

</html>