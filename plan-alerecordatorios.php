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
	<title>::SPID-Planeaci&oacute;n Estrat&eacute;gica</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('todastablas1').innerHTML = ""
			}
		}

		function actualizar(idact) {
			despliegamodal2("hidden");
			var winat = "actualizar";
			var pagaux = 'calendario1/malertas-actualizar.php?idact=' + idact;
			document.getElementById('todastablas1').innerHTML = '<div id="bgventanamodal2"><div id="ventanamodal2"><IFRAME  src="' + pagaux + '" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME></div></div>';
			despliegamodal2('visible');
		}

		function mirar_men(idalerta) {
			var winat = "alertan";
			var pagaux = 'calendario1/malertas-mirar.php?idalerta=' + idalerta;
			parent.document.getElementById('todastablas1').innerHTML = '<div id="bgventanamodal2"><div id="ventanamodal2"><IFRAME  src="' + pagaux + '" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME></div></div>';
			parent.despliegamodal2('visible');
		}

		function cancelar_men(idalerta) {
			if (confirm("Desea marcar como Cumplido este Recordatorio")) {
				document.getElementById('iddmod').value = idalerta;
				document.getElementById('ocumod').value = "1";
				document.form1.submit();
			}
		}

		function eliminar_men(idalerta) {
			if (confirm("Desea Eliminar este Recordatorio")) {
				document.getElementById('iddmod').value = idalerta;
				document.getElementById('ocumod').value = "2";
				document.form1.submit();
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<?php $_POST['idrecordatorios'] = $_GET['contenido']; ?>
	<span id="todastablas1"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("plan");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("plan"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" id="botbuscar" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<form name="form1" method="post" action="plan-alerecordatorios.php?contenido=<?php echo $_POST['idrecordatorios']; ?>">
		<input name="oculto" type="hidden" value="1">
		<input name="idrecordatorios" id="idrecordatorios" type="hidden" value="<?php echo $_POST['idrecordatorios'] ?>">
		<input name="iddmod" id="iddmod" type="hidden" value="<?php echo $_POST['iddmod'] ?>">
		<input name="ocumod" id="ocumod" type="hidden" value="<?php echo $_POST['ocumod'] ?>">
		<div class="subpantallac5" style="height:76%; overflow-x:hidden;">
			<?php
			if ($_POST['ocumod'] == '1') {
				$linkbd = conectar_bd();
				$sqlr = "UPDATE alertasdiarias SET estado='C' WHERE codigo='$_POST[iddmod]' ";
				mysql_query($sqlr, $linkbd);
			?><script>
					alert("El Recordatorio se Marco como Cumplido ");
					document.form2.ocumod.value = "0";
				</script><?php
						}
						if ($_POST['ocumod'] == '2') {
							$linkbd = conectar_bd();
							$sqlr = "DELETE FROM alertasdiarias WHERE codigo='$_POST[iddmod]' ";
							mysql_query($sqlr, $linkbd);
							?><script>
					alert("Se Elimino el El Recordatorio");
					document.form2.ocumod.value = "0";
				</script><?php
						}
						//if($_POST[oculto])
						{
							$linkbd = conectar_bd();
							$hoy = date('Y-m-d');
							$iter = 'saludo1';
							$iter2 = 'saludo2';
							$con = 1;
							$conid = 0;
							$idrecordatorios = explode("-", $_POST['idrecordatorios']);
							echo '
				<table class="inicio">        
                	<tr>
                    	<td class="titulos" colspan="9">::Lista de Recordatorios Activos</td>
						<td width="5%" class="cerrar" ><a href="#" onClick="window.close();">Cerrar</a></td>
                    </tr>
                    <tr>
                        <td class="titulos2" style="width:4%" rowspan="2">Item</td>
                        <td class="titulos2" style="width:8%" rowspan="2">Fecha</td>
                        <td class="titulos2" style="width:25%" rowspan="2">Descripci&oacute;n</td>
						<td class="titulos2" colspan="2" align="middle">Recordar Desde</td>
						<td class="titulos2" colspan="2" align="middle">Frecuencia</td>
						<td class="titulos2" style="width:6%" rowspan="2"  align="middle">Mirar</td>
						<td class="titulos2" style="width:6%" rowspan="2"  align="middle">Marcar Cumplido</td>
						<td class="titulos2" style="width:6%" rowspan="2"  align="middle">Eliminar</td>
                     </tr>
					 <tr>
						<td class="titulos2">Fecha</td>
						<td class="titulos2">Hora</td>
						<td class="titulos2">Horas</td>
						<td class="titulos2">Minutos</td>
					</tr>';
							$conid = 0;
							while ($idrecordatorios[$conid] != "") {
								$sqlr = "SELECT * FROM alertasdiarias WHERE codigo='$idrecordatorios[$conid]' AND estado='A' ";
								$res = mysql_query($sqlr, $linkbd);
								$row = mysql_fetch_row($res);
								if ($row[0] != "") {
									$desde = explode(" ", $row[3]);
									$frecuencia = explode(":", $row[4]);
									echo '
					<tr class="' . $iter . '">
						<td>' . $con . '</td>
						<td>' . $row[2] . '</td>
						<td>' . $row[5] . '</td>
						<td align="middle">' . $desde[0] . '</td>
						<td align="middle">' . $desde[1] . '</td>
						<td align="middle">' . $frecuencia[0] . '</td>
						<td align="middle">' . $frecuencia[1] . '</td>
						<td align="middle"><a href="#"><img src="imagenes/buscarep.png" onClick="mirar_men(\'' . $row[0] . '\');"/></a></td>
						<td align="middle"><a href="#"><img src="imagenes/confirm.png" onClick="cancelar_men(\'' . $row[0] . '\');"></a></td>
						<td align="middle"><a href="#"><img src="imagenes/del.png" onClick="eliminar_men(\'' . $row[0] . '\');"></a></td>
					</tr>';
									$con++;
									$aux = $iter;
									$iter = $iter2;
									$iter2 = $aux;
								}
								$conid = $conid + 1;
							}
						}
						echo '</table>';
							?>
		</div>

	</form>

</body>

</html>