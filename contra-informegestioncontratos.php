<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
session_start();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>:: IDEAL 10 - Contrataci&oacute;n</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
						break;
					case "2":
						document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
						break;
					case "3":
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
						break;
					case "4":
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "3";
					document.form2.submit();
					break;
			}
		}

		function excell() {
			alert();
			document.form2.action = "contra-informecontratosexccel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("contra");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("contra"); ?></tr>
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
			<button type="button" onClick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("contra"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="contra-informegestioncontratos.php">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['numpos'] = 0;
			$_POST['numres'] = 10;
			$_POST['nummul'] = 0;
			$vact = vigencia_usuarios($_SESSION['cedulausu']);
			$_POST['vigencias'] = $vact;
		} else {
			$vact = vigencia_usuarios($_SESSION['cedulausu']);
		}

		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="7">:: Buscar Contratos</td>
				<td class="cerrar" style="width:7%"><a onClick="location.href='contra-principal.php'">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">Fecha Inicial:</td>
				<td>

					<input name="fechaini" id="fechaini" type="text" title="DD/MM/YYYY" style="width:75%;" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" tabindex="2" />&nbsp;<a href="#" onClick="displayCalendarFor('fechaini');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
				</td>
				<td class="saludo1">Fecha Final:</td>
				<td>
					<input name="fechafin" id="fechafin" type="text" title="DD/MM/YYYY" style="width:75%;" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" tabindex="2" />&nbsp;<a href="#" onClick="displayCalendarFor('fechafin');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
				</td>
				<td class="saludo1">Vigencia Exogena:</td>
				<td>
					<select name="vigencias" id="vigencias" onChange="" style="width:100%;">
						<?php
						for ($x = $vact; $x >= $vact - 4; $x--) {
							if ($x == $_POST['vigencias']) {
								echo "<option value='$x' SELECTED>$x</option>";
							} else {
								echo "<option value='$x'>$x</option>";
							}
						}
						?>
					</select>
				</td>
				<td><input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" /></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<div class="subpantallac5" style="height:67.5%;">
			<?php
			$crit1 = " ";
			$crit2 = " ";
			if ($_POST['fechaini'] != "" xor $_POST['fechafin'] != "") {
				if ($_POST['fechaini'] == "") {
					echo "<script>despliegamodalm('visible','2','Se deben ingresar la fecha inicial ')</script>";
				} else {
					echo "<script>despliegamodalm('visible','2','Se deben ingresar la fecha final ')</script>";
				}
			} elseif ($_POST['fechaini'] != "" && $_POST['fechafin'] != "") {
				$fecini = explode("-", date('d-m-Y', strtotime($_POST['fechaini'])));
				$fecfin = explode("-", date('d-m-Y', strtotime($_POST['fechafin'])));
				if (gregoriantojd($fecfin[1], $fecfin[0], $fecfin[2]) < gregoriantojd($fecini[1], $fecini[0], $fecini[2])) {
					echo "<script>despliegamodalm('visible','2','La fecha inicial no debe ser mayor a la fecha final')</script>";
				} else {
					$cond1 = " AND TB1.fecha_registro BETWEEN CAST('$_POST[fechaini]' AS DATE) AND CAST('$_POST[fechafin]' AS DATE)";
				}
			}
			$sqlr = "SELECT TB1.numcontrato,TB1.objeto,TB1.contratista,TB1.plazo_ejecu,TB1.modalidad,TB1.tipo_contrato,TB2.codcdp,TB1.rp, TB1.fecha_registro,TB1.fecha_inicio,TB1.fecha_terminacion,TB1.codsolicitud,TB1.valor_contrato FROM contracontrato TB1, contrasoladquisiciones TB2 WHERE TB1.vigencia='$_POST[vigencias]' AND TB1.activo='1' AND TB1.codsolicitud=TB2.codsolicitud";
			$resp = mysqli_query($linkbd, $sqlr);
			$_POST['numtop'] = mysqli_num_rows($resp);
			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
			$cond2 = "";
			if ($_POST['numres'] != "-1") {
				$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
			}
			$sqlr = "SELECT TB1.numcontrato,TB1.objeto,TB1.contratista,TB1.plazo_ejecu,TB1.modalidad,TB1.tipo_contrato,TB2.codcdp,TB1.rp, TB1.fecha_registro,TB1.fecha_inicio,TB1.fecha_terminacion,TB1.codsolicitud,TB1.valor_contrato FROM contracontrato TB1, contrasoladquisiciones TB2 WHERE TB1.vigencia='$_POST[vigencias]' AND TB1.activo='1' AND TB1.codsolicitud=TB2.codsolicitud $cond1 ORDER BY TB1.numcontrato $cond2";
			$resp = mysqli_query($linkbd, $sqlr);
			$con = 1;
			$numcontrol = $_POST['nummul'] + 1;
			if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px;cursor:default;'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px;cursor:default;' >";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px;cursor:pointer;' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px;cursor:pointer;' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
			}
			if (($_POST['numpos'] == 0) || ($_POST['numres'] == "-1")) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px;cursor:default;'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px;cursor:default;'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px;cursor:pointer;' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px;cursor:pointer;' title='Inicio' onClick='saltocol(\"1\")'>";
			}
			echo "
						<table class='inicio' align='center'>
							<tr>
								<td colspan='20' class='titulos'>.: Resultados Busqueda:</td>
								<td class='submenu'>
									<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
										<option value='10'";
			if ($_POST['renumres'] == '10') {
				echo 'selected';
			}
			echo ">10</option>
										<option value='20'";
			if ($_POST['renumres'] == '20') {
				echo 'selected';
			}
			echo ">20</option>
										<option value='30'";
			if ($_POST['renumres'] == '30') {
				echo 'selected';
			}
			echo ">30</option>
										<option value='50'";
			if ($_POST['renumres'] == '50') {
				echo 'selected';
			}
			echo ">50</option>
										<option value='100'";
			if ($_POST['renumres'] == '100') {
				echo 'selected';
			}
			echo ">100</option>
										<option value='-1'";
			if ($_POST['renumres'] == '-1') {
				echo 'selected';
			}
			echo ">Todos</option>
									</select>
								</td>
							</tr>
							<tr class='saludo3'>
								<td colspan='21'>Encontrados: $_POST[numtop]</td>
							</tr>
							<tr>
								<td class='titulos2' >N&deg;</td>
								<td class='titulos2' >Objeto</td>
								<td class='titulos2' >Contratista</td>
								<td class='titulos2' >Identificaci&oacute;n</td>
								<td class='titulos2' >Rubro presupuestal</td>
								<td class='titulos2' >Tipo de rubro</td>
								<td class='titulos2' >Modalidad de selecci&oacute;n</td>
								<td class='titulos2' >Procedimiento</td>
								<td class='titulos2' >Fecha Contrato</td>
								<td class='titulos2' >Fecha Inicio</td>
								<td class='titulos2' >Fecha Terminaci&oacute;n</td>
								<td class='titulos2' >Tiempo ejecuci&oacute;n (En dias)</td>
								<td class='titulos2' >Valor contrato</td>
								<td class='titulos2' >N&deg; CDP</td>
								<td class='titulos2' >Fecha CDP</td>
								<td class='titulos2' >Valor CDP</td>
								<td class='titulos2' >N&deg; RP</td>
								<td class='titulos2' >Fecha RP</td>
								<td class='titulos2' >Valor RP</td>
								<td class='titulos2' >Prorrogas</td>
								<td class='titulos2' >Adiciones</td>
							</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			while ($row = mysqli_fetch_row($resp)) {
				$contratista = buscatercero($row[2]);
				/*$duraciones=explode('/', $row[3]);
						if ($duraciones[0]==""){$plazdi=0;}
						else{$plazdi=$duraciones[0];}
						if ($duraciones[1]==""){$plazme=0;}
						else{$plazme=$duraciones[1];}
						$plazo="";
						if($plazdi==0)
						{
							if($plazme==1){$plazo="$plazme Mes";}
							else {$plazo="$plazme Meses";}
						}
						elseif($plazme==0)
						{
							if($plazdi==1){$plazo="$plazdi d�a";}
							else {$plazo="$plazdi d�as";}
						}
						else
						{
							if($plazdi==1){$plazo="$plazdi d�a";}
							else {$plazo="$plazdi d�as";}
							if($plazme==1){$plazo="$plazo y $plazme Mes";}
							else {$plazo="$plazo y $plazme Meses";}
						}*/
				$sqlrm = "SELECT descripcion_valor FROM dominios WHERE valor_inicial='$row[4]' AND nombre_dominio='MODALIDAD_SELECCION' AND (valor_final is NULL or valor_final='')";
				$resm = mysqli_query($linkbd, $sqlrm);
				$rowm = mysqli_fetch_row($resm);
				$sqlrcl = "SELECT nombre FROM contraclasecontratos WHERE id='$row[5]'";
				$rescl = mysqli_query($linkbd, $sqlrcl);
				$rowcl = mysqli_fetch_row($rescl);
				$sqlrn = "SELECT rubro FROM contrasoladquisicionesgastos WHERE codsolicitud='$row[11]'";
				$resn = mysqli_query($linkbd, $sqlrn);
				$rown = mysqli_fetch_row($resn);
				$sqlrs = "SELECT nombre,clasificacion,tipo FROM pptocuentas WHERE cuenta='$rown[0]'";
				$res = mysqli_query($linkbd, $sqlrs);
				$rowi = mysqli_fetch_row($res);
				$plazodias = calculaPlazoDias($row[0]);
				$sqlrcdp = "select distinct * from pptocdp where pptocdp.vigencia='" . $_POST['vigencias'] . "' and pptocdp.consvigencia='" . $row[6] . "' ";
				$rowcdp = mysqli_fetch_row(mysqli_query($linkbd, $sqlrcdp));
				$modfecha1 = date("d-m-Y", strtotime($rowcdp[3]));
				$sqlrrp = "select distinct * from pptorp where pptorp.vigencia='" . $_POST['vigencias'] . "' and pptorp.consvigencia='" . $row[7] . "' ";
				$rowrp = mysqli_fetch_row(mysqli_query($linkbd, $sqlrrp));
				$rpfecha1 = date("d-m-Y", strtotime($rowrp[4]));
				echo "
							<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
	onMouseOut=\"this.style.backgroundColor=anterior\">
								<td>$row[0]</td>
								<td>$row[1]</td>
								<td>$contratista</td>
								<td>$row[2]</td>
								<td>$rown[0]</td>
								<td>$rowi[1]</td>
								<td>$rowm[0]</td>
								<td>$rowcl[0]</td>
								<td>" . date('d-m-Y', strtotime($row[8])) . "</td>
								<td>" . date('d-m-Y', strtotime($row[9])) . "</td>
								<td>" . date('d-m-Y', strtotime($row[10])) . "</td>
								<td>$plazodias</td>
								<td>$row[12]</td>
								<td>$row[6]</td>
								<td>$modfecha1</td>
								<td>$rowcdp[4]</td>
								<td>$row[7]</td>
								<td>$rpfecha1</td>
								<td>$rowrp[6]</td>
								<td></td>
								<td></td>
							</tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			if ($_POST['numtop'] == 0) {
				echo "
						<table class='inicio'>
							<tr>
								<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda $tibusqueda<img src='imagenes\alert.png' style='width:25px'></td>
							</tr>
						</table>";
			}
			echo "
						</table>
						<table class='inicio'>
							<tr>
								<td style='text-align:center;'>
									<a>$imagensback</a>&nbsp;
									<a>$imagenback</a>&nbsp;&nbsp;";
			if ($nuncilumnas <= 9) {
				$numfin = $nuncilumnas;
			} else {
				$numfin = 9;
			}
			for ($xx = 1; $xx <= $numfin; $xx++) {
				if ($numcontrol <= 9) {
					$numx = $xx;
				} else {
					$numx = $xx + ($numcontrol - 9);
				}
				if ($numcontrol == $numx) {
					echo "<a onClick='saltocol(\"$numx\")'; style='color:#24D915;cursor:pointer;'> $numx </a>";
				} else {
					echo "<a onClick='saltocol(\"$numx\")'; style='color:#000000;cursor:pointer;'> $numx </a>";
				}
			}
			echo "		&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
								</td>
							</tr>
						</table>";
			?>
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
	</form>
</body>

</html>