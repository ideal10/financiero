<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "contra-productos-ventana.php";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta, variable) {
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
					case "5":
						document.getElementById('ventanam').src = "ventana-elimina1.php?titulos=" + mensa + "&idresp=" + pregunta + "&variable=" + variable;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta, variable) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
				case "2":
					document.form2.elimina.value = variable;
					//eli=document.getElementById(elimina);
					vvend = document.getElementById('elimina');
					//eli.value=elimina;
					vvend.value = variable;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {}

		function pdf() {
			document.form2.action = "presu-ejecuciongastospdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excell() {
			document.form2.action = "presu-ejecuciongastosexcel2.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function validar() {
			document.getElementById('oculto').value = '3';
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='presu-ejecucionpresupuestal.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="presu-ejecuciongastos2.php">
		<input type="hidden" name="vigencia" id="vigencia" value="<?php echo $_POST['vigencia']; ?>">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vigencia = $vigusu;
		if ($_POST['bc'] != '') {
			$nresul = buscacuentapres($_POST['cuenta'], 2);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				/* $linkbd=conectar_bd();
			  $sqlr="select *from pptocuentaspptoinicial where cuenta=$_POST[cuenta] and vigencia=". $vigusu;
			  $res=mysql_query($sqlr,$linkbd);
			  $row=mysql_fetch_row($res);
			  $_POST[valor]=$row[5];		  
			  $_POST[valor2]=$row[5];	*/
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="8">.: Ejecucion Gastos</td>
				<td width="7%" class="cerrar"><a href="presu-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td width="10%" class="saludo1">Fecha Inicial:</td>
				<td width="10%"><input type="hidden" value="<?php echo ${$vigusu} ?>" name="vigencias"><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px;" align="absmiddle" border="0"></a> </td>
				<td width="10%" class="saludo1">Fecha Final: </td>
				<td width="10%"><input name="fecha2" type="text" id="fc_1198971546" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/calendario04.png" style="width:20px;" align="absmiddle" border="0"></a>
				</td>
				<td style="width=5%" class="saludo1">Ver: </td>
				<td style="width=10%">
					<select name="vereg" id="vereg" style='width: 100%;'>
						<option value="1" <?php if ($_POST['vereg'] == '1') echo 'selected="selected"'; ?>>TODOS</option>
						<option value="2" <?php if ($_POST['vereg'] == '2') echo 'selected="selected"'; ?>>SGR</option>
					</select>
				</td>
				<td width="5%">
					<input type="button" name="generar" value="Generar" onClick="validar()">
					<input type="hidden" value="<?php echo $_POST['oculto']; ?>" name="oculto" id="oculto">
				</td>
				<td width="33%"></td>
			</tr>
		</table>
		<?php
		if ($_POST['oculto'] == 2) {
			preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha1);
			$fechaf = $fecha1[3] . "-" . $fecha1[2] . "-" . $fecha1[1];
			preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha2'], $fecha2);
			$fechaf2 = $fecha2[3] . "-" . $fecha2[2] . "-" . $fecha2[1];
			if ($_POST['vereg'] == '1') {
				if ($fecha1[3] == $fecha2[3]) {
					$correcto = 1;
					$sqlv = "SELECT vigencia, vigenciaf FROM pptocuentas WHERE vigencia='$fecha1[3]' AND regalias='S'";
					$resv = mysql_query($sqlv, $linkbd);
					if (mysql_num_rows($resv) != 0) {
						$todos = 1;
					} else {
						$todos = 0;
					}
				} else {
					$correcto = 0;
					echo "<script>despliegamodalm('visible','1','El Presupuesto General SOLO Aplica para Una Vigencia');</script>";
				}
			} elseif ($_POST['vereg'] == '2') {
				if ($fecha1[3] == $fecha2[3]) {
					$correcto = 1;
					$sqlv = "SELECT vigencia, vigenciaf FROM pptocuentas WHERE vigencia='$fecha1[3]' AND regalias='S'";
					//echo $sqlv;
					$resv = mysql_query($sqlv, $linkbd);
					if (mysql_num_rows($resv) != 0) {
						$todos = 1;
					} else {
						$todos = 0;
					}
				} else {
					$numvig = $fecha2[3] - $fecha1[3];
					if (($numvig > 0) && ($numvig < 3)) {
						$vigenciarg = $fecha1[3] . ' - ' . $fecha2[3];
						$sqlv2 = "SELECT * FROM pptocuentas WHERE vigenciarg='$vigenciarg'";
						$resv2 = mysql_query($sqlv2, $linkbd);
						if (mysql_num_rows($resv2) != 0) {
							$correcto = 1;
							if ($numvig > 0) {
								$todos = 1;
							} else {
								$sqlv = "SELECT vigencia, vigenciaf FROM pptocuentas WHERE vigencia='$fecha1[3]' AND regalias='S'";
								$resv = mysql_query($sqlv, $linkbd);
								if (mysql_num_rows($resv) != 0) {
									$todos = 1;
								} else {
									$todos = 0;
								}
							}
						} else {
							$correcto = 0;
							echo "<script>despliegamodalm('visible','1','Su Busqueda NO corresponde a una Vigencia del SGR');</script>";
						}
					} else {
						$correcto = 0;
						echo "<script>despliegamodalm('visible','1','La Vigencia para SGR se puede Consultar Maximo por 2 Años');</script>";
					}
				}
			}
		}
		//**** busca cuenta
		if ($_POST['bc'] != '') {
			$nresul = buscacuentapres($_POST['cuenta'], 2);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				/*$linkbd=conectar_bd();
				$sqlr="select *from pptocuentas where cuenta=$_POST[cuenta] and vigencia=$vigusu";
				$res=mysql_query($sqlr,$linkbd);
				$row=mysql_fetch_row($res);
				$_POST[valor]=$row[5];		  
				$_POST[valor2]=$row[5];	*/
		?>
				<script>
					document.form2.fecha.focus();
					document.form2.fecha.select();
				</script>
			<?php
			} else {
				$_POST['ncuenta'] = "";
			?>
				<script>
					alert("Cuenta Incorrecta");
					document.form2.cuenta.focus();
				</script>
		<?php
			}
		}
		?>
		<table>

		</table>
		<?php
		if ($_POST['oculto'] == 3) {
		?>
			<div class="subpantallap" style="height:66.6%; width:99.6%; ">

				<?php
				$_POST['vigencia'] = $_SESSION['vigencia'];
				$var1 = [];
				$var2 = [];
				$var3 = [];
				$var4 = [];
				$var5 = [];
				$var6 = [];
				$var7 = [];
				$var8 = [];
				$var9 = [];
				$var10 = [];
				$var11 = [];
				$var12 = [];
				$var13 = [];
				$var14 = [];
				$var15 = [];
				$var16 = [];
				$_POST['cuenta'] = [];
				$_POST['nombre'] = [];
				$_POST['pid'] = [];
				$_POST['pic'] = [];
				$_POST['adc'] = [];
				$_POST['red'] = [];
				$_POST['cred'] = [];
				$_POST['contra'] = [];
				$_POST['ppto'] = [];
				$_POST['cdpd'] = [];
				$_POST['cdpc'] = [];
				$_POST['rpd'] = [];
				$_POST['rpc'] = [];
				$_POST['cxpd'] = [];
				$_POST['cxpc'] = [];
				$_POST['cxp'] = [];
				$_POST['egd'] = [];
				$_POST['egc'] = [];
				$_POST['cee'] = [];
				$_POST['saldos'] = [];
				$_POST['tipo'] = [];


				$c1 = [];
				$c2 = [];
				$c3 = [];
				$c4 = [];
				$c5 = [];
				$c6 = [];
				$c7 = [];
				$c8 = [];
				$iter = "zebra1";
				$iter2 = "zebra2";
				$tipo = [];
				$regalias = [];
				echo "<table class='inicio'>
			<tr class='titulos'>
				<td colspan='15'>.: Ejecucion Cuentas</td>
			</tr>
			<tr class='titulos2'>
				<td>Cuenta</td>
				<td >Nombre</td>
				<td >Fuentes</td>
				<td >Presupuesto Inicial</td>
				<td >Adicion</td>
				<td >Reduccion</td>
				<td >Credito</td>
				<td >Contra Credito</td>
				<td >Presupuesto Definitivo</td>
				<td >Disponibilidad</td>
				<td >Compromisos</td>
				<td >Obligaciones</td>
				<td >Pagos</td>
				<td >Saldo</td>
				<td >%</td>
			</tr>
			
			";
				$fech1 = preg_split("#\\/#m", $_POST['fecha']);
				$fech2 = preg_split("#\\/#m", $_POST['fecha2']);
				$f1 = $fech1[2] . "-" . $fech1[1] . "-" . $fech1[0];
				$f2 = $fech2[2] . "-" . $fech2[1] . "-" . $fech2[0];

				//--CUENTAS
				if ($_POST['vereg'] == '2') {
					$sq = "select vigencia,vigenciaf from pptocuentas where regalias='S' and (vigencia=$vigusu or vigenciaf=$vigusu)";
					$r = mysql_query($sq, $linkbd);
					$row = mysql_fetch_array($r);
					$vigreg = $row[0];
					$vigregf = $row[1];
					$cond1 = "and regalias='S' and vigencia='$vigusu1'";
					$sqlr = "select cuenta,nombre,tipo, sideforigen from pptocuentas where (cuenta like '2%' or cuenta like '3%' or cuenta like '4%' or cuenta like '5%' or cuenta like 'R%') and vigencia=$vigreg and vigenciaf=$vigregf and regalias='S'  order by cuenta asc";
					$vigusu = '';
				} else {
					$vigusu = "and vigencia=" . $_POST['vigencia'] . "";
					$sqlr = "select cuenta,nombre,tipo, sideforigen,regalias from pptocuentas where (cuenta like '2%' or cuenta like '3%' or cuenta like '4%' or cuenta like '5%' or cuenta like 'R%') $vigusu and regalias='N' order by cuenta asc";
				}

				$vigusu = "and p1.vigencia=" . $_POST['vigencia'] . "";
				// echo $sqlr;
				$res = mysql_query($sqlr, $linkbd);
				while ($row = mysql_fetch_row($res)) {
					$var1[] = $row[0];
					$var2[] = $row[1];
					$tipo[] = $row[2];
					$sideforigen[] = $row[3];
					$regalias[] = $row[4];
				}
				// echo count($var1);
				// for($x=0;$x<count($var1);$x++){
				// echo $var1[$x]."<br>";
				// }

				//--P.I
				// $totalpi1=0;
				// $totalpi2=0;
				// // $sqlr1="SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE p1.tipo_comp=1 and p1.cuenta like '2%' and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) $vigusu	GROUP BY tipo_comp,cuenta ORDER BY CUENTA ASC";
				// // echo $sqlr1;
				// // $res1=mysql_query($sqlr1,$linkbd);
				// // while($row1=mysql_fetch_row($res1)){
				// // $c1[]=$row1[0];
				// // $var3[]=$row1[1];
				// // $var4[]=$row1[2];
				// // $totalpi1+=$row1[1];
				// // $totalpi2+=$row1[2];
				// // }
				// //--ADICION
				// $totalad=0;
				// $sqlr2="SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE p1.tipo_comp=2 and p1.cuenta like '2%' and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 $vigusu GROUP BY tipo_comp,cuenta ORDER BY CUENTA ASC";
				// $res2=mysql_query($sqlr2,$linkbd);
				// while($row2=mysql_fetch_row($res2)){
				// $c2[]=$row2[0];
				// $var5[]=$row2[1];
				// $totalad+=$row2[1];
				// }
				// //--REDUCCION
				// $totalred=0;
				// $sqlr3="SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE p1.tipo_comp=3 and p1.cuenta like '2%' and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and p1.estado=1 $vigusu GROUP BY tipo_comp,cuenta ORDER BY CUENTA ASC";

				// $res3=mysql_query($sqlr3,$linkbd);
				// while($row3=mysql_fetch_row($res3)){
				// $c3[]=$row3[0];
				// $var6[]=$row3[2];
				// $totalred+=$row3[2];
				// }
				// //--TRASLADOS
				// $totalcred=0;
				// $totalcontra=0;
				// $sqlr8="SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE p1.tipo_comp=5 and p1.cuenta like '2%' and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and p1.estado=1 $vigusu GROUP BY tipo_comp,cuenta ORDER BY CUENTA ASC";
				// $res8=mysql_query($sqlr8,$linkbd);
				// while($row8=mysql_fetch_row($res8)){
				// $c8[]=$row8[0];
				// $var15[]=$row8[1];
				// $var16[]=$row8[2];
				// $totalred+=$row8[1];
				// $totalcontra+=$row8[2];
				// }
				// //--CDP
				// $totalcdp1=0;
				// $totalcdp2=0;
				// $sqlr4="SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE p1.tipo_comp=6 and p1.cuenta like '2%' and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu GROUP BY tipo_comp,cuenta ORDER BY CUENTA ASC";
				// $res4=mysql_query($sqlr4,$linkbd);
				// while($row4=mysql_fetch_row($res4)){
				// $c4[]=$row4[0];
				// $var7[]=$row4[1];
				// $var8[]=$row4[2];
				// $totalcdp1+=$row4[1];
				// $totalcdp2+=$row4[2];
				// }
				// //--RP
				// $totalrp1=0;
				// $totalrp2=0;
				// $sqlr5="SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE p1.tipo_comp=7 and p1.cuenta like '2%' and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu GROUP BY tipo_comp,cuenta ORDER BY CUENTA ASC";
				// $res5=mysql_query($sqlr5,$linkbd);
				// while($row5=mysql_fetch_row($res5)){
				// $c5[]=$row5[0];
				// $var9[]=$row5[1];
				// $var10[]=$row5[2];
				// $totalrp1+=$row5[1];
				// $totalrp2+=$row5[2];
				// }
				// //--OBLIGACIONES
				// $totalob1=0;
				// $totalob2=0;
				// $sqlr6="SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE (p1.tipo_comp=8 or p1.tipo_comp=9)  and p1.cuenta like '2%' and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha BETWEEN '$f1' AND '$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu GROUP BY cuenta ORDER BY CUENTA ASC";
				// //echo $sqlr6;
				// $res6=mysql_query($sqlr6,$linkbd);
				// while($row6=mysql_fetch_row($res6)){
				// $c6[]=$row6[0];
				// $var11[]=$row6[1];
				// $var12[]=$row6[2];
				// $totalob1+=$row6[1];
				// $totalob2+=$row6[2];
				// }
				// //--PAGOS
				// $totalpag1=0;
				// $totalpag2=0;
				// $sqlr7="SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE p1.tipo_comp=11 and p1.cuenta like '2%' and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu GROUP BY tipo_comp,cuenta ORDER BY CUENTA ASC";
				// $res7=mysql_query($sqlr7,$linkbd);
				// while($row7=mysql_fetch_row($res7)){
				// $c7[]=$row7[0];
				// $var13[]=$row7[1];
				// $var14[]=$row7[2];
				// $totalpag1+=$row7[1];
				// $totalpag2+=$row7[2];
				// }
				//---
				$cont1 = 0;
				$cont2 = 0;
				$cont3 = 0;
				$cont4 = 0;
				$cont5 = 0;
				$cont6 = 0;
				$cont7 = 0;
				$cont8 = 0;
				$s1 = $s2 = $s3 = $s4 = $s5 = $s6 = $s7 = $s8 = $s9 = $s10 = $s11 = $s12 = 0;
				$totalsaldos = 0;
				for ($x = 0; $x < count($var1); $x++) {
					$_POST['cuenta'][] = $var1[$x];
					$_POST['nombre'][] = $var2[$x];
					$_POST['tipo'][] = $tipo[$x];
					if ($tipo[$x] == 'Mayor') {

						$s = "style='font-weight:bold; font-size:9px;'";
					} else {
						$s = "style='font-size:9px;'";
					}
					echo "<tr class='$iter' $s>			
				<td>$var1[$x]</td>
				<td>$var2[$x]</td>
				";
					$fuente = buscafuenteppto($var1[$x], $vigusu);
					$cdfuente = substr($fuente, 0, strpos($fuente, "_"));
					echo "<td>" . $fuente . "</td>";
					// P.I
					if ($tipo[$x] == 'Auxiliar') {
						$sqlr1 = "SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE p1.tipo_comp=1 and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) $vigusu	and p1.cuenta=$var1[$x]";
						$res1 = mysql_query($sqlr1, $linkbd);
						$row1 = mysql_fetch_row($res1);
						// if($var1[$x]=='203010101') echo $sqlr1;
						$sqlrr = "select sum(valdebito) from pptocomprobante_det p1 where tipo_comp=1 and cuenta=$var1[$x] and (tipomovimiento=3 or tipomovimiento=2) and estado!=0 $vigusu";
						$resr = mysql_query($sqlrr, $linkbd);
						$rr = mysql_fetch_row($resr);
						// echo $var1[$x]."-".$c1[$cont1]." ";
						// echo "
						// <td>".number_format($var3[$cont1],2,",",".")."</td>
						// <td>".number_format($var4[$cont1],2,",",".")."</td>";
						echo "<td>" . number_format((float) ($row1[1] ?? 0), 2, ",", ".") . "</td>";
						$s1 = $row1[1];
						$s2 = $row1[2] - $rr[0];
						$_POST['pid'][] = $row1[1];
						$_POST['pic'][] = $row1[2] - $rr[0];
						$cont1 += 1;
					}
					if ($tipo[$x] == 'Mayor') {
						$sqlrr = "select sum(valdebito) from pptocomprobante_det p1 where tipo_comp=1 and cuenta like '" . $var1[$x] . "%' and (tipomovimiento=3 or tipomovimiento=2) and estado!=0 $vigusu";
						$resr = mysql_query($sqlrr, $linkbd);
						$rr = mysql_fetch_row($resr);
						$sqlr = "select sum(p1.valdebito),sum(p1.valcredito) from pptocomprobante_det p1, pptocomprobante_cab p2 where p1.cuenta like '" . $var1[$x] . "%' and p1.tipo_comp=1 and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) $vigusu";
						$res = mysql_query($sqlr, $linkbd);
						$row = mysql_fetch_row($res);
						if ($row[0] == 0) {
							$row[0] = 0;
						}
						if ($row[1] == 0) {
							$row[1] = 0;
						}
						// echo "
						// <td>".number_format($row[0],2,",",".")."</td>
						// <td>".number_format($row[1],2,",",".")."</td>";
						echo "<td>" . number_format((float) ($row[0] ?? 0), 2, ",", ".") . "</td>";
						$s1 = $row[0];
						$s2 = $row[1] - $rr[0];
						$_POST['pid'][] = $row[0];
						$_POST['pic'][] = $row[1] - $rr[0];
					}

					//ADICIONES
					if ($tipo[$x] == 'Auxiliar') {
						$sqlr2 = "SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE p1.tipo_comp=2 and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 $vigusu and p1.cuenta=$var1[$x] ";
						$res2 = mysql_query($sqlr2, $linkbd);
						$row2 = mysql_fetch_row($res2);
						echo "
				<td>" . number_format((float) ($row2[1] ?? 0), 2, ",", ".") . "</td>";
						$s3 = $row2[1];
						$_POST['adc'][] = $row2[1];
						$cont2 += 1;
					}
					if ($tipo[$x] == 'Mayor') {
						$sqlr = "select sum(p1.valdebito),sum(p1.valcredito) from pptocomprobante_det p1, pptocomprobante_cab p2 where p1.cuenta like '" . $var1[$x] . "%' and p1.tipo_comp=2 and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) $vigusu";
						$res = mysql_query($sqlr, $linkbd);
						$row = mysql_fetch_row($res);
						if ($row[0] == 0) {
							$row[0] = 0;
						}
						echo "
				<td>" . number_format((float) ($row[0] ?? 0), 2, ",", ".") . "</td>";
						$s3 = $row[0];
						$_POST['adc'][] = $row[0];
					}
					//REDUCCIONES
					if ($tipo[$x] == 'Auxiliar') {
						$sqlr3 = "SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE p1.tipo_comp=3 and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and p1.estado=1 $vigusu and p1.cuenta=$var1[$x] ";
						$res3 = mysql_query($sqlr3, $linkbd);
						$row3 = mysql_fetch_row($res3);
						echo "<td>" . number_format((float) ($row3[2] ?? 0), 2, ",", ".") . "</td>";
						$_POST['red'][] = $row3[2];
						$s4 = $row3[2];
						$cont3 += 1;
					}
					if ($tipo[$x] == 'Mayor') {
						$sqlr = "select sum(p1.valdebito),sum(p1.valcredito) from pptocomprobante_det p1, pptocomprobante_cab p2 where p1.cuenta like '" . $var1[$x] . "%' and p1.tipo_comp=3 and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) $vigusu";
						$res = mysql_query($sqlr, $linkbd);
						$row = mysql_fetch_row($res);
						if ($row[1] == 0) {
							$row[1] = 0;
						}
						echo "
				<td>" . number_format((float) ($row[1] ?? 0), 2, ",", ".") . "</td>";
						$_POST['red'][] = $row[1];
						$s4 == $row[1];
					}
					//TRASLADOS
					if ($tipo[$x] == 'Auxiliar') {
						$sqlr8 = "SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE p1.tipo_comp=5 and p1.cuenta=$var1[$x] and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and p1.estado=1 $vigusu ";
						$res8 = mysql_query($sqlr8, $linkbd);
						$row8 = mysql_fetch_row($res8);
						echo "
				<td>" . number_format((float) ($row8[1] ?? 0), 2, ",", ".") . "</td>
				<td>" . number_format((float) ($row8[2] ?? 0), 2, ",", ".") . "</td>";
						$_POST['cred'][] = $row8[1];
						$_POST['contra'][] = $row8[2];
						$cont8 += 1;
					}
					if ($tipo[$x] == 'Mayor') {
						$sqlr = "select sum(p1.valdebito),sum(p1.valcredito) from pptocomprobante_det p1, pptocomprobante_cab p2 where p1.cuenta like '" . $var1[$x] . "%' and p1.tipo_comp=5 and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and p1.estado=1 $vigusu";
						$res = mysql_query($sqlr, $linkbd);
						$row = mysql_fetch_row($res);
						if ($row[0] == 0) {
							$row[0] = 0;
						}
						echo "
				<td>" . number_format((float) ($row[0] ?? 0), 2, ",", ".") . "</td>
				<td>" . number_format((float) ($row[1] ?? 0), 2, ",", ".") . "</td>";
						$_POST['cred'][] = $row[0];
						$_POST['contra'][] = $row[1];
					}
					//PRESUPUESTO DEFINITIVO
					$pptodef = $_POST['pid'][$x] + $_POST['adc'][$x] - $_POST['red'][$x] + $_POST['cred'][$x] - $_POST['contra'][$x];
					$_POST['ppto'][] = $pptodef;
					echo "<td>" . number_format((float) ($pptodef ?? 0), 2, ",", ".") . "</td>";
					//CDP
					if ($tipo[$x] == 'Auxiliar') {
						$sqlr4 = "SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE p1.tipo_comp=6 and p1.cuenta=$var1[$x] and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu ";
						$res4 = mysql_query($sqlr4, $linkbd);
						$row4 = mysql_fetch_row($res4);

						$sqlrr = "select sum(valdebito),sum(valcredito) from pptocomprobante_det p1 where tipo_comp=6 and cuenta=$var1[$x] and (tipomovimiento=3 or tipomovimiento=2) and estado!=0 and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu";
						$resr = mysql_query($sqlrr, $linkbd);
						$rr = mysql_fetch_row($resr);
						//echo $rr[1];
						// echo "
						// <td>".number_format($var7[$cont4],2,",",".")."</td>
						// <td>".number_format($var8[$cont4],2,",",".")."</td>";
						echo "<td>" . number_format(($row4[1] - $rr[1]), 2, ",", ".") . "</td>";
						$_POST['cdpd'][] = ($row4[1] - $rr[1]);
						$_POST['cdpc'][] = ($row4[2] - $rr[0]);
						$s5 = ($row4[1] - $rr[1]);
						$s6 = ($row4[2] - $rr[0]);
						$cont4 += 1;
					}
					if ($tipo[$x] == 'Mayor') {
						$sqlrr = "select sum(valdebito),sum(valcredito) from pptocomprobante_det p1 where tipo_comp=6 and cuenta like '" . $var1[$x] . "%' and (tipomovimiento=3 or tipomovimiento=2) and estado!=0 and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu";
						//echo $sqlrr."</br>";
						// if($var1[$x]=='4130108040101'){echo $sqlrr."</br>";}
						$resr = mysql_query($sqlrr, $linkbd);
						$rr = mysql_fetch_row($resr);
						$sqlr = "select sum(p1.valdebito),sum(p1.valcredito) from pptocomprobante_det p1, pptocomprobante_cab p2 where p1.cuenta like '" . $var1[$x] . "%' and p1.tipo_comp=6 and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and p1.estado!=0 and p2.estado!=0 and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu";
						//echo $sqlr."</br>";
						// if($var1[$x]=='4130108040101'){echo $sqlr."</br>";}
						$res = mysql_query($sqlr, $linkbd);
						$row = mysql_fetch_row($res);
						if ($row[0] == 0) {
							$row[0] = 0;
						}
						if ($row[1] == 0) {
							$row[1] = 0;
						}
						// echo "
						// <td>".number_format($row[0],2,",",".")."</td>
						// <td>".number_format($row[1],2,",",".")."</td>";
						echo "<td>" . number_format(($row[0] - $rr[1]), 2, ",", ".") . "</td>";
						// if($var1[$x]=='4130108040101'){echo "".$row[0]."-".$rr[1]."</br>";}
						// if($var1[$x]=='4130108040101'){echo "".$row[1]."-".$rr[0]."</br>";}
						$_POST['cdpd'][] = ($row[0] - $rr[1]);
						$_POST['cdpc'][] = ($row[1] - $rr[0]);
						$s5 = ($row[0] - $rr[1]);
						$s6 = ($row[1] - $rr[0]);
					}
					//RP
					if ($tipo[$x] == 'Auxiliar') {
						$sqlr5 = "SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE p1.tipo_comp=7 and p1.cuenta=$var1[$x] and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu ";
						$res5 = mysql_query($sqlr5, $linkbd);
						$row5 = mysql_fetch_row($res5);
						$sqlrr = "select sum(valdebito),sum(valcredito) from pptocomprobante_det p1 where tipo_comp=7 and cuenta=$var1[$x] and (tipomovimiento=3 or tipomovimiento=2) and estado!=0 and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu";
						$resr = mysql_query($sqlrr, $linkbd);
						$rr = mysql_fetch_row($resr);
						//echo $rr[1];
						// echo "
						// <td>".number_format($var9[$cont5],2,",",".")."</td>
						// <td>".number_format($var10[$cont5],2,",",".")."</td>";
						echo "<td>" . number_format(($row5[1] - $rr[1]), 2, ",", ".") . "</td>";
						$_POST['rpd'][] = ($row5[1] - $rr[1]);
						$_POST['rpc'][] = ($row5[2] - $rr[0]);
						$s7 = ($row5[1] - $rr[1]);
						$s8 = ($row5[2] - $rr[0]);
						$cont5 += 1;
					}
					if ($tipo[$x] == 'Mayor') {
						$sqlrr = "select sum(valdebito),sum(valcredito) from pptocomprobante_det p1 where tipo_comp=7 and cuenta like '" . $var1[$x] . "%' and (tipomovimiento=3 or tipomovimiento=2) and estado!=0 $vigusu";
						// if($var1[$x]=='2'){echo $sqlrr."</br>";}
						$resr = mysql_query($sqlrr, $linkbd);
						$rr = mysql_fetch_row($resr);
						$sqlr = "select DISTINCT sum(p1.valdebito),sum(p1.valcredito) from pptocomprobante_det p1, pptocomprobante_cab p2 where p1.cuenta like '" . $var1[$x] . "%' and p1.tipo_comp=7 and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and p1.estado!=0 and p2.estado!=0 and p1.fecha>='$f1' and p1.fecha<='$f2'  $vigusu";
						// if($var1[$x]=='2'){echo $sqlr."</br>";}
						$res = mysql_query($sqlr, $linkbd);
						$row = mysql_fetch_row($res);
						if ($row[0] == 0) {
							$row[0] = 0;
						}
						if ($row[1] == 0) {
							$row[1] = 0;
						}
						// echo "
						// <td>".number_format($row[0],2,",",".")."</td>
						// <td>".number_format($row[1],2,",",".")."</td>";
						echo "<td>" . number_format(($row[0] - $rr[1]), 2, ",", ".") . "</td>";
						// if($var1[$x]=='2'){echo "".$row[0]."-".$rr[1]."</br>";}
						// if($var1[$x]=='2'){echo "".$row[1]."-".$rr[0]."</br>";}
						$_POST['rpd'][] = ($row[0] - $rr[1]);
						$_POST['rpc'][] = ($row[1] - $rr[0]);
						$s7 = ($row[0] - $rr[1]);
						$s8 = ($row[1] - $rr[0]);
					}
					//CXP
					if ($tipo[$x] == 'Auxiliar') {
						$sqlr6 = "SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE (p1.tipo_comp=8 or p1.tipo_comp=9)  and p1.cuenta=$var1[$x] and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha BETWEEN '$f1' AND '$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu ";
						$res6 = mysql_query($sqlr6, $linkbd);
						$row6 = mysql_fetch_row($res6);
						// echo "
						// <td>".number_format($var11[$cont6],2,",",".")."</td>
						// <td>".number_format($var12[$cont6],2,",",".")."</td>";
						echo "<td>" . number_format((float) ($row6[1] ?? 0), 2, ",", ".") . "</td>";
						$_POST['cxpd'][] = $row6[1];
						$_POST['cxpc'][] = $row6[2];
						$s9 = $row6[1];
						$s10 = $row6[2];
						$cont6 += 1;
					}
					if ($tipo[$x] == 'Mayor') {
						$sqlr = "select sum(p1.valdebito),sum(p1.valcredito) from pptocomprobante_det p1, pptocomprobante_cab p2 where p1.cuenta like '" . $var1[$x] . "%' and (p1.tipo_comp=8 or p1.tipo_comp=9) and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu";
						$res = mysql_query($sqlr, $linkbd);
						$row = mysql_fetch_row($res);
						if ($row[0] == 0) {
							$row[0] = 0;
						}
						if ($row[1] == 0) {
							$row[1] = 0;
						}
						// echo "
						// <td>".number_format($row[0],2,",",".")."</td>
						// <td>".number_format($row[1],2,",",".")."</td>";
						echo "<td>" . number_format((float) ($row[0] ?? 0), 2, ",", ".") . "</td>";
						$_POST['cxpd'][] = $row[0];
						$_POST['cxpc'][] = $row[1];
						$s9 = $row[0];
						$s10 = $row[1];
					}
					$_POST['cee'][] = $_POST['rpd'][$x] - $_POST['cxpd'][$x];
					//EGRESO
					if ($tipo[$x] == 'Auxiliar') {
						$sqlr7 = "SELECT p1.cuenta,sum(p1.valdebito),sum(p1.valcredito), p1.tipo_comp FROM pptocomprobante_det p1, pptocomprobante_cab p2 WHERE (p1.tipo_comp=11 or p1.tipo_comp=10) and p1.cuenta=$var1[$x] and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu ";
						$res7 = mysql_query($sqlr7, $linkbd);
						$row7 = mysql_fetch_row($res7);
						// echo "
						// <td>".number_format($var13[$cont7],2,",",".")."</td>
						// <td>".number_format($var14[$cont7],2,",",".")."</td>";
						echo "<td>" . number_format((float) ($row7[1] ?? 0), 2, ",", ".") . "</td>";
						$_POST['egd'][] = $row7[1];
						$_POST['egc'][] = $row7[2];
						$s11 = $row7[1];
						$s12 = $row7[2];
						$cont6 += 1;
					}
					if ($tipo[$x] == 'Mayor') {
						$sqlr = "select sum(p1.valdebito),sum(p1.valcredito) from pptocomprobante_det p1, pptocomprobante_cab p2 where p1.cuenta like '" . $var1[$x] . "%' and (p1.tipo_comp=11 or p1.tipo_comp=10) and p1.numerotipo=p2.numerotipo and p1.tipo_comp=p2.tipo_comp and p2.fecha>='$f1' and p2.fecha<='$f2' and p1.tipomovimiento=1 and (p1.estado=1 or p1.estado=4) and p1.fecha>='$f1' and p1.fecha<='$f2' $vigusu";
						$res = mysql_query($sqlr, $linkbd);
						$row = mysql_fetch_row($res);
						if ($row[0] == 0) {
							$row[0] = 0;
						}
						if ($row[1] == 0) {
							$row[1] = 0;
						}
						// echo "
						// <td>".number_format($row[0],2,",",".")."</td>
						// <td>".number_format($row[1],2,",",".")."</td>";
						echo "<td>" . number_format((float) ($row[0] ?? 0), 2, ",", ".") . "</td>";
						$_POST['egd'][] = $row[0];
						$_POST['egc'][] = $row[1];
						$s11 = $row[0];
						$s12 = $row[1];
					}
					$_POST['cxp'][] = $_POST['cxpd'][$x] - $_POST['egd'][$x];
					$saldo = $_POST['ppto'][$x] - $_POST['cdpd'][$x];
					$_POST['saldos'][] = $saldo;
					$totalsaldos += $saldo;
					$porcentaje = (($s2 + $s4 + $s6 + $s8 + $s10 + $s12) * 100) / ($s1 + $s3 + $s5 + $s7 + $s9 + $s11);
					$porcentaje = (int)$porcentaje;
					echo "
				<td>" . number_format((float) ($saldo ?? 0), 2, ",", ".") . "</td>
				<td>$porcentaje %</td>";
					echo "</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					echo "
				<input type='hidden' name='cuenta[]' id='cuenta[]' value='" . $_POST['cuenta'][$x] . "'>
				<input type='hidden' name='nombre[]' id='nombre[]' value='" . $_POST['nombre'][$x] . "'>
				<input type='hidden' name='fuente[]' id='fuente[]' value='" . $fuente . "'>
				<input type='hidden' name='pid[]' id='pid[]' value='" . $_POST['pid'][$x] . "'>
				<input type='hidden' name='pic[]' id='pic[]' value='" . $_POST['pic'][$x] . "'>
				<input type='hidden' name='adc[]' id='adc[]' value='" . $_POST['adc'][$x] . "'>
				<input type='hidden' name='red[]' id='red[]' value='" . $_POST['red'][$x] . "'>
				<input type='hidden' name='cdpd[]' id='cdpd[]' value='" . $_POST['cdpd'][$x] . "'>
				<input type='hidden' name='cdpc[]' id='cdpc[]' value='" . $_POST['cdpc'][$x] . "'>
				<input type='hidden' name='rpd[]' id='rpd[]' value='" . $_POST['rpd'][$x] . "'>
				<input type='hidden' name='rpc[]' id='rpc[]' value='" . $_POST['rpc'][$x] . "'>
				<input type='hidden' name='cxpd[]' id='cxpd[]' value='" . $_POST['cxpd'][$x] . "'>
				<input type='hidden' name='cxpc[]' id='cxpc[]' value='" . $_POST['cxpc'][$x] . "'>
				<input type='hidden' name='egd[]' id='egd[]' value='" . $_POST['egd'][$x] . "'>
				<input type='hidden' name='egc[]' id='egc[]' value='" . $_POST['egc'][$x] . "'>
				<input type='hidden' name='saldos[]' id='saldos[]' value='" . $_POST['saldos'][$x] . "'>
				<input type='hidden' name='cred[]' id='cred[]' value='" . $_POST['cred'][$x] . "'>
				<input type='hidden' name='contra[]' id='contra[]' value='" . $_POST['contra'][$x] . "'>
				<input type='hidden' name='ppto[]' id='ppto[]' value='" . $_POST['ppto'][$x] . "'>
				<input type='hidden' name='cxp[]' id='cxp[]' value='" . $_POST['cxp'][$x] . "'>
				<input type='hidden' name='cee[]' id='cee[]' value='" . $_POST['cee'][$x] . "'>
				<input type='hidden' name='sideforigen[]' id='sideforigen[]' value='" . $_POST['sideforigen'][$x] . "'>
				<input type='hidden' name='tipo[]' id='tipo[]' value='" . $_POST['tipo'][$x] . "'>
				";
				}
				echo "
			<tr class='titulos2'>
				<td ></td>
				<td ></td>
				<td ></td>
				<td >Presupuesto Inicial</td>
				<td >Adicion</td>
				<td >Reduccion</td>
				<td >Credito</td>
				<td >Contra-Credito</td>
				<td >Presupuesto Definitivo</td>
				<td >Disponibilidad</td>
				<td >Registros</td>
				<td >Obligaciones</td>
				<td >Pagos</td>
				<td >Saldo</td>
				<td ></td>
			</tr>
			<tr style='font-size:10px;'>
				<td></td>
				<td ></td>
				<td>Totales:</td>
				<td class='saludo3'>" . number_format((float) ($totalpi1 ?? 0), 2, ",", ".") . "</td>
				<td class='saludo3'>" . number_format((float) ($totalad ?? 0), 2, ",", ".") . "</td>
				<td class='saludo3'>" . number_format((float) ($totalred ?? 0), 2, ",", ".") . "</td>
				<td class='saludo3'>" . number_format((float) ($totalcred ?? 0), 2, ",", ".") . "</td>
				<td class='saludo3'>" . number_format((float) ($totalcontra ?? 0), 2, ",", ".") . "</td>
				<td class='saludo3'>" . number_format(0, 2, ",", ".") . "</td>
				<td class='saludo3'>" . number_format((float) ($totalcdp1 ?? 0), 2, ",", ".") . "</td>
				<td class='saludo3'>" . number_format((float) ($totalrp1 ?? 0), 2, ",", ".") . "</td>
				<td class='saludo3'>" . number_format((float) ($totalob1 ?? 0), 2, ",", ".") . "</td>
				<td class='saludo3'>" . number_format((float) ($totalpag1 ?? 0), 2, ",", ".") . "</td>
				<td class='saludo3'>" . number_format((float) ($totalsaldos ?? 0), 2, ",", ".") . "</td>
				<td></td>
			</tr>";

				echo "</table>";
				?>
			</div>
		<?php
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>