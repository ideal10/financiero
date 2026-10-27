<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
sesion();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: SPID - Tesoreria</title>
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

		function funcionmensaje() {
			document.location.href = "teso-buscareportecobropredial.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;
			}
		}

		function pdf() {
			document.form2.action = "pdfcobropredial_masivo.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excel() {
			document.form2.action = "xlscobropredial_masivo.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<script>
		function buscar() {
			document.form2.buscav.value = '1';
			document.form2.submit();
		}
	</script>

	<script>
		function buscavigencias(objeto) {
			document.form2.buscav.value = '1';
			document.form2.buscarvig.value = '1';
			vvigencias = document.getElementsByName('dselvigencias[]');
			vtotalpred = document.getElementsByName("dpredial[]");
			vtotaliqui = document.getElementsByName("dhavaluos[]");
			vtotalbomb = document.getElementsByName("dimpuesto1[]");
			vtotalmedio = document.getElementsByName("dimpuesto2[]");
			vtotalintp = document.getElementsByName("dipredial[]");
			vtotalintb = document.getElementsByName("dinteres1[]");
			vtotalintma = document.getElementsByName("dinteres2[]");
			vtotaldes = document.getElementsByName("ddescuentos[]");
			sumar = 0;
			sumarp = 0;
			sumarb = 0;
			sumarma = 0;
			sumarint = 0;
			sumarintp = 0;
			sumarintb = 0;
			sumarintma = 0;
			sumardes = 0;
			for (x = 0; x < vvigencias.length; x++) {
				if (vvigencias.item(x).checked) {
					sumar = sumar + parseFloat(vtotaliqui.item(x).value);
					sumarp = sumarp + parseFloat(vtotalpred.item(x).value);
					sumarb = sumarb + parseFloat(vtotalbomb.item(x).value);
					sumarma = sumarma + parseFloat(vtotalmedio.item(x).value);
					sumarint = sumarint + parseFloat(vtotalintp.item(x).value) + parseFloat(vtotalintb.item(x).value) + parseFloat(vtotalintma.item(x).value);
					sumarintp = sumarintp + parseFloat(vtotalintp.item(x).value);
					sumarintb = sumarintb + parseFloat(vtotalintb.item(x).value);
					sumarintma = sumarintma + parseFloat(vtotalintma.item(x).value);
					sumardes = sumardes + parseFloat(vtotaldes.item(x).value);
				}
			}

			document.form2.totliquida.value = sumar;
			document.form2.totliquida2.value = sumar;
			document.form2.totpredial.value = sumarp;
			document.form2.totbomb.value = sumarb;
			document.form2.totamb.value = sumarma;
			document.form2.totint.value = sumarint;
			document.form2.intpredial.value = sumarintp;
			document.form2.intbomb.value = sumarintb;
			document.form2.intamb.value = sumarintma;
			document.form2.totdesc.value = sumardes;
		}

		function excell() {
			document.form2.action = "teso-reportecobropredial_masivoexcel.php";
			//document.form2.action="ejemplo.php";
			//document.form2.excel.value=1;
			document.form2.target = "_BLANK";
			document.form2.submit();
			refrescar();

		}

		function refrescar() {
			document.form2.excel.value = "";
			document.form2.action = "";
			document.form2.target = "";
			//document.form2.submit();
		}
	</script>

	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />

	<script>
		var valordeuda = document.getElementById('valordeuda').value;
	</script>

	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='teso-reportecobropredial_masivo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscareportecobropredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-gestionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
			<button type="button" onclick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<!--
			<button type="button" <?php //if($_POST[oculto]!="") { ?> onClick="pdf()" <?php //} ?> class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			-->
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<?php
	$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
	$vigencia = $vigusu;
	?>
	<?php
	if (0 > diferenciamesesfechas_f2($_POST['fecha'], $_POST['fechaav'])) {
	?>
		<script>
			alert("LA FECHA DE PROYECCION DE LIQUIDACION NO PUEDE SER MENOR A LA FECHA ACTUAL")
		</script>
		<?php
		$_POST['fechaav'] = $_POST['fecha'];
	}
	//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
	if (!$_POST['oculto']) {
		$linkbd = conectar_bd();
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['fechaav'] = $_POST['fecha'];
		$_POST['vigencia'] = $vigusu;
		$check1 = "checked";
		$sqlr = "select *from tesotasainteres where vigencia=" . $vigusu;
		//echo $sqlr;
		$res = mysql_query($sqlr, $linkbd);
		$r = mysql_fetch_row($res);
		$tasam = [];
		$tasam[0] = $r[6];
		$tasam[1] = $r[7];
		$tasam[2] = $r[8];
		$tasam[3] = $r[9];
		$tasamoratoria[0] = 0;

		preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fecha'], $fecha);
		//			$fechaactual=$fecha[3]."-".$fecha[2]."-".$fecha[1];
		//$fecha[2]=round($fecha[2],0);
		//echo "<br>ve:".round($fecha[2],0);
		if ($fecha[2] <= 3) {
			$tasamoratoria[0] = $tasam[0];
		} else {
			if ($fecha[2] <= 6) {
				$tasamoratoria[0] = $tasam[1];
			} else {
				if ($fecha[2] <= 9) {
					$tasamoratoria[0] = $tasam[2];
				} else {
					$tasamoratoria[0] = $tasam[3];
				}
			}
		}
		$_POST['tasamora'] = $tasamoratoria[0];
		if ($_POST['tasamora'] == 0) {
		?>
			<script>
				alert("LA TASA DE INTERES DE MORA ES CERO (0) POR FAVOR ACTUALIZAR EL VALOR")
			</script>
	<?php
		}
		$_POST['tasa'] = 0;
		$_POST['predial'] = 0;
		$_POST['descuento'] = 0;
		//***** BUSCAR FECHAS DE INCENTIVOS
		preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fecha'], $fecha);
		$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
		$sqlr = "select *from tesodescuentoincentivo where vigencia=" . $vigusu . " and ingreso='01' and estado='S'";
		$res = mysql_query($sqlr, $linkbd);
		//echo $sqlr;
		while ($r = mysql_fetch_row($res)) {

			if ($r[7] <= $fechaactual && $fechaactual <= $r[8]) {
				$fdescuento = $r[2];
				$_POST['descuento'] = $r[2];
			} elseif ($fechaactual > $r[9] && $fechaactual <= $r[10]) {
				$fdescuento = $r[2];
				$_POST['descuento'] = $r[3];
			} elseif ($fechaactual > $r[11] && $fechaactual <= $r[12]) {
				$fdescuento = $r[2];
				$_POST['descuento'] = $r[4];
			} else {
				$ulfedes = explode("-", $r[12]);
			}
		}
		//*************cuenta caja
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_CAJA'";
		$res = mysql_query($sqlr, $linkbd);
		while ($row = mysql_fetch_row($res)) {
			$_POST['cuentacaja'] = $row[0];
		}
		$sqlr = "select max(numerotipo) from comprobante_cab where tipo_comp='8' ";
		$res = mysql_query($sqlr, $linkbd);
		$consec = 0;
		while ($r = mysql_fetch_row($res)) {
			$consec = $r[0];
		}
		$consec += 1;
		$_POST['idcomp'] = $consec;
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['fechaav'] = $fec;
		$_POST['valor'] = 0;
	} else {
		$linkbd = conectar_bd();
		$sqlr = "select *from tesotasainteres where vigencia=" . $vigusu;
		//		echo $sqlr;
		$res = mysql_query($sqlr, $linkbd);
		$r = mysql_fetch_row($res);
		$tasam = [];
		$tasam[0] = $r[6];
		$tasam[1] = $r[7];
		$tasam[2] = $r[8];
		$tasam[3] = $r[9];
		$tasamoratoria[0] = 0;
		$sqlr = "select *from tesotasainteres where vigencia=" . $vigusu;
		//echo $sqlr;
		$res = mysql_query($sqlr, $linkbd);
		$r = mysql_fetch_row($res);
		$tasam = [];
		$tasam[0] = $r[6];
		$tasam[1] = $r[7];
		$tasam[2] = $r[8];
		$tasam[3] = $r[9];
		$tasamoratoria[0] = 0;

		preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fechaav'], $fecha);
		//			$fechaactual=$fecha[3]."-".$fecha[2]."-".$fecha[1];
		//echo $fecha[2];
		if ($fecha[2] <= 3) {
			$tasamoratoria[0] = $tasam[0];
		} else {
			if ($fecha[2] <= 6) {
				$tasamoratoria[0] = $tasam[1];
			} else {
				if ($fecha[2] <= 9) {
					$tasamoratoria[0] = $tasam[2];
				} else {
					$tasamoratoria[0] = $tasam[3];
				}
			}
		}
		$_POST['tasamora'] = $tasamoratoria[0];
		preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fechaav'], $fecha);
		$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
		$sqlr = "select *from tesodescuentoincentivo where vigencia=" . $vigusu . " and ingreso='01' and estado='S'";
		$res = mysql_query($sqlr, $linkbd);
		//echo $sqlr;
		while ($r = mysql_fetch_row($res)) {

			if ($r[7] <= $fechaactual && $fechaactual <= $r[8]) {
				$fdescuento = $r[2];
				$_POST['descuento'] = $r[2];
			} elseif ($fechaactual > $r[9] && $fechaactual <= $r[10]) {
				$fdescuento = $r[2];
				$_POST['descuento'] = $r[3];
			} elseif ($fechaactual > $r[11] && $fechaactual <= $r[12]) {
				$fdescuento = $r[2];
				$_POST['descuento'] = $r[4];
			} else {
				$ulfedes = explode("-", $r[12]);
			}
		}
	}

	switch ($_POST['tabgroup1']) {
		case 1:
			$check1 = 'checked';
			break;
		case 2:
			$check2 = 'checked';
			break;
		case 3:
			$check3 = 'checked';
	}

	?>
	<form name="form2" method="post" action="teso-reportecobropredial_masivo.php">
		<?php
		$linkbd = conectar_bd();
		$sqlr = "Select max(idconsulta) from tesocobroreporte";
		$res = mysql_query($sqlr, $linkbd);
		$row = mysql_fetch_row($res);
		$_POST['idconsul'] = $row[0] + 1;

		$sqlr = "select *from configbasica where estado='S'";
		$res = mysql_query($sqlr, $linkbd);
		while ($row = mysql_fetch_row($res)) {
			$nit = $row[0];
			$rs = $row[1];
			$nalca = $row[6];
		}
		echo "
				 <input type='hidden' name='dvigencias[]' value='$_POST[dvigencias]'/>
				 <input type='hidden' name='dcodcatas[]' value='$_POST[dcodcatas]' />
				 <input type='hidden' name='dvaloravaluo[]' value='$_POST[dvaloravaluo]'/>
				 <input type='hidden' name='dtasavig[]' value='$_POST[dtasavig]'/>
				 <input type='hidden' name='dpredial[]' value='$_POST[dpredial]' />
				 <input type='hidden' name='dipredial[]' value='$_POST[dipredial]' />
				 <input type='hidden' name='dimpuesto1[]' value='$_POST[dimpuesto1]' />
				 <input type='hidden' name='dinteres1[]' value='$_POST[dinteres1]' />
				 <input type='hidden' name='dimpuesto2[]' value='$_POST[dimpuesto2]' />
				 <input type='hidden' name='dinteres2[]' value='$_POST[dinteres2]' />
				 <input type='hidden' name='ddescuentos[]' value='$_POST[ddescuentos]' >
				 <input type='hidden' name='davaluos[]' value='$_POST[davaluos]'>
				 <input type='hidden' name='dhavaluos[]' value='$_POST[dhavaluos]'/>
				 <input type='hidden' name='dias[]' value='$_POST[dias]'>
				 <input type='hidden' name='dselvigencias2[]' value='$_POST[dselvigencias2]' >
				 <input type='hidden' name='varcheck[]' value='$_POST[varcheck]' >
				 ";

		/*
			if($_POST[buscav]=='1')
		 	{
				$_POST[dcuentas]=array();
				$_POST[dncuentas]=array();
				$_POST[dtcuentas]=array();		 
				$_POST[dvalores]=array();

				$linkbd=conectar_bd();
				$sqlr="select *from tesopredios where cedulacatastral=".$_POST[codcat]." ";
			 //echo "s:$sqlr";
			 	$res=mysql_query($sqlr,$linkbd);
			 	while($row=mysql_fetch_row($res))
			  	{
			  		*/
		//$_POST[vigencia]=$row[0];


		/*
					$_POST[catastral]=$row[0];
					$_POST[ntercero]=$row[6];
				  	$_POST[tercero]=$row[5];
				  	$_POST[direccion]=$row[7];
				  	$_POST[ha]=$row[8];
				  	$_POST[mt2]=$row[9];
				  	$_POST[areac]=$row[10];
				  	$_POST[avaluo]=number_format($row[11],2);
				  	$_POST[avaluo2]=number_format($row[11],2);
				  	$_POST[vavaluo]=$row[11];*/

		//$_POST[tipop]=$row[14];
		/*
				  	if($_POST[tipop]=='urbano')
					{
						$_POST[estrato]=$row[15];
						$tipopp=$row[15];
					}
					else
					{
						$_POST[rangos]=$row[15];
						$tipopp=$row[15];}
					*/
		// $_POST[dcuentas][]=$_POST[estrato];		

		//$_POST[dtcuentas][]=$row[1];		 
		//$_POST[dvalores][]=$row[5];


		/*
				 		$sqlr2="select *from tesotarifaspredial where vigencia='".$vigusu."' and tipo='$_POST[tipop]' and estratos=$tipopp";
					//echo $sqlr2;

				 		$res2=mysql_query($sqlr2,$linkbd);

			 			while($row2=mysql_fetch_row($res2))
					  	{
					   		$_POST[tasa]=$row2[5];
					   		$_POST[predial]=($row2[5]/1000)*$_POST[vavaluo];
					   		$_POST[predial]=number_format($_POST[predial],2);
					  	}*/
		//}
		// echo "dc:".$_POST[dcuentas];
		//}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="9">Liquidar Predial</td>
				<td width="72" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">Busqueda No:</td>
				<td><input name="numpredial" type="text" value="<?php echo $_POST['idconsul'] ?>" size="8" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>

				<td class="saludo1">Fecha:</td>
				<td><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>

				<td class="saludo1">Vigencia:</td>
				<td><input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" maxlength="2" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>

				<td class="saludo1">Tasa Interes Mora:</td>
				<td><input name="tasamora" type="text" value="<?php echo $_POST['tasamora'] ?>" size="5" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>%</td>

				<td class="saludo1">Descuento:</td>
				<td><input name="descuento" type="text" value="<?php echo $_POST['descuento'] ?>" size="5" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>%</td>

			</tr>

			<tr>
				<td class="saludo1">Proy Liquidaci&oacuten:</td>
				<td><input name="fechaav" type="text" value="<?php echo $_POST['fechaav'] ?>" maxlength="10" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" readonly> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a></td>

				<td width="128" class="saludo1">Codigo Catastral Inicial:</td>
				<td><input id="codcat" type="text" name="codcat" size="20" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['codcat'] ?>"><input type="hidden" value="0" name="bt"> <a href="#" onClick="	mypop=window.open('catastral-ventana2.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a><input type="hidden" name="chacuerdo" value="1"><input type="hidden" value="1" name="oculto"></td>


				<td width="128" class="saludo1">Codigo Catastral Final:</td>
				<td><input id="codcat2" type="text" name="codcat2" size="20" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['codcat2'] ?>"><a href="#" onClick="mypop=window.open('catastral-ventana3.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a></td>

				<td class="saludo1">Deuda superior a:</td>
				<td><input name="deudasuperior" id="deudasuperior" type="text" value="<?php echo "$_POST[deudasuperior]"; ?>" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"></td>

				<!--			<td width="128" class="saludo1">Valor:</td>
					<td>
						<select name="operv">
							<?php
							/*					if($_POST[operv]=='>='){
								echo'<option value=">=" selected="selected">>=</option>
								<option value="=">=</option>
								<option value="<="><=</option>';
							}
							elseif($_POST[operv]=='='){
								echo'<option value=">=">>=</option>
								<option value="=" selected="selected">=</option>
								<option value="<="><=</option>';
							}
							elseif($_POST[operv]=='<='){
								echo'<option value=">=">>=</option>
								<option value="=">=</option>
								<option value="<=" selected="selected"><=</option>';
							}
							else{
								echo'<option value=">=">>=</option>
								<option value="=">=</option>
								<option value="<="><=</option>';
							}*/
							?>
						</select>
						<select name="valorv">
							<?php
							/*if($_POST[valorv]=='0'){
								echo'<option value="0" selected="selected">0</option>
								<option value="100000">100.000</option>
								<option value="200000">200.000</option>';
							}
							elseif($_POST[valorv]=='100000'){
								echo'<option value="0">0</option>
								<option value="100000" selected="selected">100.000</option>
								<option value="200000">200.000</option>';
							}
							elseif($_POST[valorv]=='200000'){
								echo'<option value="0">0</option>
								<option value="100000">100.000</option>
								<option value="200000" selected="selected">200.000</option>';
							}
							else{
								echo'<option value="0">0</option>
								<option value="100000">100.000</option>
								<option value="200000">200.000</option>';
							}*/
							?>
						</select>
					</td>-->

				<td>
					<input type="hidden" value="<?php echo $_POST['buscav'] ?>" name="buscav" id="buscav">
					<input type="button" name="buscarb" id="buscarb" value="   Buscar   " onclick="buscar()">
				</td>
			</tr>
			<tr>
				<td class="saludo1" style='width:10%'>Tipo:</td>
				<td>
					<select name="tipop">
						<option value="">Seleccione ...</option>
						<option value="urbano" <?php if ($_POST['tipop'] == 'urbano') echo "SELECTED" ?>>Urbano</option>
						<option value="rural" <?php if ($_POST['tipop'] == 'rural') echo "SELECTED" ?>>Rural</option>
					</select>
				</td>

			</tr>

		</table>

		<div class="subpantallac6">
			<table class="inicio">
				<tr>
					<td colspan="12" class="titulos">Periodos a Liquidar </td>
				</tr>
				<tr>
					<td class="titulos2">Vigencia</td>
					<td class="titulos2">Codigo Catastral</td>
					<td class="titulos2">Predial</td>
					<td class="titulos2">Intereses</td>
					<td class="titulos2">Sobretasa Bombe</td>
					<td class="titulos2">Intereses</td>
					<td class="titulos2">Sobretasa Amb</td>
					<td class="titulos2">Intereses</td>
					<td class="titulos2">Descuentos</td>
					<td class="titulos2">Valor Total</td>
					<td class="titulos2">Dias Mora</td>
					<td width="3%" class="titulos2">Sel
						<input type='hidden' name='buscarvig' id='buscarvig'>
					</td>
				</tr>

				<?php
				if ($_POST['buscav'] == '1') {


					$crit01 = '';
					if ($_POST['tipop'] != '') {
						$crit01 = "AND tipopredio='$_POST[tipop]'";
					}
					$sqlr = "select distinct cedulacatastral, estratos,tipopredio,nombrepropietario from tesopredios where tesopredios.cedulacatastral between '$_POST[codcat]' and '$_POST[codcat2]' and tesopredios.estado='S' AND DOCUMENTO<>'$nit' AND nombrepropietario NOT LIKE '%NACION E%' $crit01 ORDER BY tesopredios.cedulacatastral  ";
					$resp = mysql_query($sqlr, $linkbd);
					//echo $sqlr."<br>";
					$sq = "select interespredial from tesoparametros ";
					$result = mysql_query($sq, $linkbd);
					$rw = mysql_fetch_row($result);
					$interespredial = $rw[0];
					while ($rp = mysql_fetch_row($resp)) {
						//echo $rp[0]."<br>";
						preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fechaav'], $fecha);
						$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						//$tasaintdiaria=(pow((1+$_POST[tasamora]/100),(1/365))-1); Compuesta
						$tasaintdiaria = ($_POST['tasamora'] / 100);
						$cuentavigencias = 0;
						$tdescuentos = 0;
						//echo $rp[0]."</br>";
						$sqlr1 = "Select distinct *from tesoprediosavaluos where tesoprediosavaluos.codigocatastral=$rp[0] and   tesoprediosavaluos.estado='S' and tesoprediosavaluos.pago='N'  order by tesoprediosavaluos.vigencia ASC";
						//echo $sqlr1."</br>";
						$res1 = mysql_query($sqlr1, $linkbd);
						// echo $sqlr1 ."<br>";
						$cuentavigencias = mysql_num_rows($res1);
						$cv = 0;
						// echo "cv-".$cuentasvigencias."<br>";
						if ($cuentavigencias > 0) {
							while ($r = mysql_fetch_row($res1)) {
								$sqlr2 = "select *from tesotarifaspredial where vigencia='" . $r[0] . "' and tipo='$rp[2]' and estratos='$rp[1]'";
								//echo $sqlr2;
								$res2 = mysql_query($sqlr2, $linkbd);
								$row2 = mysql_fetch_row($res2);
								$base = $r[2];
								$valorperiodo = $base * ($row2[5] / 1000);
								$tasav = $row2[5];
								$predial = $base * ($row2[5] / 1000);
								$valoringresos = 0;
								$sidescuentos = 0;
								//****buscar en el concepto del ingreso *******
								$intereses = [];
								$valoringreso = [];
								$in = 0;

								if ($cuentavigencias > 1) {
									if ($vigusu == $r[0] && $_POST['descuento'] > 0) {
										$diasd = 0;
										$totalintereses = 0;
										$sidescuentos = 0;
									} elseif ($interespredial == 'inicioanio') //Si se cuentan los dias desde el principio del año 
									{
										//$fechaini=mktime(0,0,0,$ulfedes[1],$ulfedes[2],$r[0]);
										$fechaini = mktime(0, 0, 0, 1, 1, $r[0]);
										$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
										$difecha = $fechafin - $fechaini;
										$diasd = $difecha / (24 * 60 * 60);
										$diasd = floor($diasd);
										$totalintereses = 0;
									} else //Si se cuentan los dias desde el final de descuento incentivo 
									{
										$fechaini = mktime(0, 0, 0, $ulfedes[1], $ulfedes[2], $r[0]);
										$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
										$difecha = $fechafin - $fechaini;
										$diasd = $difecha / (24 * 60 * 60);
										$diasd = floor($diasd);
										$totalintereses = 0;
									}
								} else { //********* si solo debe la actual vigencia
									$diasd = 0;
									$totalintereses = 0;
									$tdescuentos = 0;
									$sidescuentos = 1;
									// echo "Aqui";
									if ($vigusu == $r[0] && $_POST['descuento'] > 0) {
										$pdescuento = $_POST['descuento'] / 100;
										$tdescuentos += round(($valorperiodo) * $pdescuento, 0);
									} elseif ($interespredial == 'inicioanio') //Si se cuentan los dias desde el principio del año 
									{
										//$fechaini=mktime(0,0,0,$ulfedes[1],$ulfedes[2],$r[0]);
										$fechaini = mktime(0, 0, 0, 1, 1, $r[0]);
										$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
										$difecha = $fechafin - $fechaini;
										$diasd = $difecha / (24 * 60 * 60);
										$diasd = floor($diasd);
										$totalintereses = 0;
									} else //Si se cuentan los dias desde el final de descuento incentivo 
									{
										$fechaini = mktime(0, 0, 0, $ulfedes[1], $ulfedes[2], $r[0]);
										$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
										$difecha = $fechafin - $fechaini;
										$diasd = $difecha / (24 * 60 * 60);
										$diasd = floor($diasd);
										$totalintereses = 0;
									}
								}

								$sqlr2 = "select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and vigencia=$vigusu order by concepto";
								//echo $sqlr2;
								$res3 = mysql_query($sqlr2, $linkbd);
								$stot = 0;

								while ($r3 = mysql_fetch_row($res3)) {
									if ($r3[5] > 0 && $r3[5] < 100) {

										if ($r3[2] == '03') {
											// echo $tasaintdiaria."-";
											$valoringreso[0] = round($valorperiodo * ($r3[5] / 100), 0);
											$valoringresos += round($valorperiodo * ($r3[5] / 100), 0);
											//$intereses[0]=ceil($valoringreso[0]*(pow(1+$tasaintdiaria,$diasd)-1));  Compuesta
											$intereses[0] = round(($valoringreso[0] * $diasd * $tasaintdiaria) / 365, 0);
											$totalintereses += $intereses[0];
										}

										if ($r3[2] == '02') {
											$valoringreso[1] = round($valorperiodo * ($r3[5] / 100), 0);
											$valoringresos += round($valorperiodo * ($r3[5] / 100), 0);
											//$intereses[1]=ceil($valoringreso[1]*(pow(1+$tasaintdiaria,$diasd)-1)); Compuesta
											$intereses[1] = round(($valoringreso[1] * $diasd * $tasaintdiaria) / 365, 0);
											$totalintereses += $intereses[1];
										}

										if ($sidescuentos == 1 && '03' == $r3[2]) {
											$tdescuentos += round($valoringreso[0] * $pdescuento, 0);
										}
										//echo $totalintereses."-";				
									}
								}

								$valorperiodo += $valoringresos;
								//$ipredial=ceil($predial*(pow(1+$tasaintdiaria,$diasd)-1));
								$ipredial = round(($predial * $tasaintdiaria * $diasd) / 365, 0);
								$totalpredial = round($valorperiodo + $totalintereses + $ipredial, 0);
								$totalpagar = round($totalpredial - round($tdescuentos, 0), 0);
								$ch = esta_en_array($_POST['dselvigencias'], $r[0]);
								if ($ch == 1)
									//{
									$chk = "checked";

								# code...

								// }
								//*************	
								$_POST['nompropietario'][] = $rp[3];
								$_POST['dvigencias'][] = $r[0];
								$_POST['dcodcatas'][] = $r[1];
								$_POST['dvaloravaluo'][] = $base;
								$_POST['dtasavig'][] = $tasav;
								$_POST['dpredial'][] = $predial;
								$_POST['dipredial'][] = $ipredial;
								$_POST['dimpuesto1'][] = $valoringreso[0];
								$_POST['dinteres1'][] = $intereses[0];
								$_POST['dimpuesto2'][] = $valoringreso[1];
								$_POST['dinteres2'][] = $intereses[1];
								$_POST['ddescuentos'][] = $tdescuentos;
								$_POST['davaluos'][] = number_format($totalpagar, 2);
								$_POST['dhavaluos'][] = $totalpagar;
								$_POST['dias'][] = $diasd;
								$_POST['dselvigencias'][] = $r[0];
								$_POST['varcheck'][] = $chk;

								//$_POST[totalc]=$_POST[totalc]+$_POST[dhavaluos][$x];
								//$_POST[totalcf]=number_format($_POST[totalc],2,".",",");
								//$ageliqui=$ageliqui." ".$_POST[dselvigencias][$x];
							}
							//$resultado = convertir($_POST[totliquida]);
							//$_POST[letras]=$resultado." PESOS M/CTE";	
							//			$_POST[valmax]=$cn;	
						} //***fin condicion de total vigencias
					} //****fin del while principal				
					$xx = 1;
					$varconta = count((array) $_POST['dvigencias']);
					// echo "varc-".$varconta;
					$xy = 0;
					while ($xx < $varconta) {
						$sumatotal = 0;
						for ($xy = 0; $xy < $varconta; $xy++) {
							if ($_POST['dcodcatas'][$xy] == $_POST['dcodcatas'][$xx]) {
								$sumatotal = $sumatotal + $_POST['davaluos'][$xy];
							}
						}
						$sumafinal = $sumatotal * 1000;
						if ($sumafinal >= $_POST['deudasuperior']) {
							echo "
								<input type='hidden' name='dvigencias[]' id='dvigencias[]' value='" . $_POST['dvigencias'][$xx] . "'>
								<input type='hidden' name='dcodcatas[]' id='dcodcatas[]' value='" . $_POST['dcodcatas'][$xx] . "'>
								<input type='hidden' name='davaluos[]' id='davaluos[]' value='" . $_POST['davaluos'][$xx] . "'>";
							echo "
									 <tr>
										<td class='saludo1'>" . $_POST['dvigencias'][$xx] . "</td>
										<td class='saludo1'>" . $_POST['dcodcatas'][$xx] . "</td>
										<td class='saludo1'>" . $_POST['dpredial'][$xx] . "</td>
										<td class='saludo1'>" . $_POST['dipredial'][$xx] . "</td>
										<td class='saludo1'>" . $_POST['dimpuesto1'][$xx] . "</td>
										<td class='saludo1'>" . $_POST['dinteres1'][$xx] . "</td>
										<td class='saludo1'>" . $_POST['dimpuesto2'][$xx] . "</td>
										<td class='saludo1'>" . $_POST['dinteres2'][$xx] . "</td>
										<td class='saludo1'>" . $_POST['ddescuentos'][$xx] . "</td>
										<td class='saludo1'>" . $_POST['davaluos'][$xx] . "</td>
										<td class='saludo1'>" . $_POST['dias'][$xx] . "</td>
										<td class='saludo1'><input type='checkbox' name='dselvigencias[]' value='" . $_POST['dselvigencias2'][$xx] . "' onClick='buscavigencias(this)' " . $_POST['varcheck'][$xx] . "></td></tr>";
						}
						$xx++;
					}
				?>
			</table>
		<?php
				}

		?>
		</div>
		<?php

		if ($_POST['oculto'] == '2') {


			$linkbd = conectar_bd();
			$valconta = 0;
			$query = mysql_query("SELECT MAX(idconsulta) AS id FROM tesocobroreporte");
			if ($row = mysql_fetch_row($query)) {
				$id = trim($row[0]);
			}

			preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

			$xy = 0;
			$disc = count((array) $_POST['dcodcatas']);
			$nuevo = "";
			$actual = "";
			$id = $id + 1;
			for ($v = 0; $v < $disc; $v++) {


				$sumatotal = 0;
				$cont = $v;
				$igual = 1;
				$totalint = $_POST['dipredial'][$v] + $_POST['dinteres1'][$v] + $_POST['dinteres2'][$v];


				for ($xy = 0; $xy < $disc; $xy++) {
					if ($_POST['dcodcatas'][$xy] == $_POST['dcodcatas'][$v]) {

						$sumatotal = $sumatotal + $_POST['davaluos'][$xy];
					}
				}

				$sumafinal = $sumatotal * 1000;
				if ($sumafinal >= $_POST['deudasuperior']) {
					while ($igual == 1) {
						if ($_POST['dcodcatas'][$v] == $_POST['dcodcatas'][$cont]) {
							$sqlr = "INSERT INTO tesocobroreporte (idconsulta,vigencia,codcatastral,predial,intereses1,sobretasabombe,intereses2,sobretasamb,intereses3,descuentos,totalinteres,valortotal,diasmora,tasavig, avaluo) VALUES ('$id','" . $_POST['dvigencias'][$v] . "','" . $_POST['dcodcatas'][$v] . "','" . $_POST['dpredial'][$v] . "','" . $_POST['dipredial'][$v] . "','" . $_POST['dimpuesto1'][$v] . "','" . $_POST['dinteres1'][$v] . "','" . $_POST['dimpuesto2'][$v] . "','" . $_POST['dinteres2'][$v] . "','" . $_POST['ddescuentos'][$v] . "','$totalint','" . $_POST['davaluos'][$v] . "','" . $_POST['dias'][$v] . "','" . $_POST['dtasavig'][$v] . "','" . $_POST['dvaloravaluo'][$v] . "')";
							mysql_query($sqlr, $linkbd);
							$valconta++;
						}
						$igual = 0;
					}
				}
				$totalint = 0;
			}
			if ($valconta == 0) {
				echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la petición');</script>";
			} else {
				echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
			}
		}
		?>
	</form>

	</td>
	</tr>
	</table>
</body>

</html>