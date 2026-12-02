<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_bd();
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$idc = $_GET['dc'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script type="text/javascript" src="css/funciones.js"></script>
	<script type="text/javascript" src="css/sweetalert.js"></script>
	<script type="text/javascript" src="css/sweetalert.min.js"></script>


	<title>IDEAL 10 SAS - Tesoreria</title>
	<script>
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}
	</script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script language="JavaScript1.2">
		function validarsel() {
			var tiposel = $("#tipomovimiento").val();
			var ruta = "";


			if (tiposel == "201") {
				ruta = "teso-notabancaria_div.php";
				$("#oculto").val("");
			}
			if (tiposel == "401") {
				ruta = "teso-editanotasbancarias_div.php";
				$("#oculto").val("");
			}
			//alert("t:"+ruta);
			// var parametros = "";
			//     $.ajax({
			//         data: parametros,
			//         url: ruta,
			//         type: 'post',
			//         beforeSend: function () {
			//             $("#notabandiv").html("Procesando, espere por favor...");
			//         },
			//         success: function (response) {
			// 			alert("re"+response)
			//             $("#notabandiv").html(response);
			//         }
			// 	});
			document.form2.submit();
		}

		function validar() {
			document.form2.submit();
		}
	</script>
	<script>
		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script>
		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "" && document.form2.valor.value != "" && document.form2.gastobancario.value != "") {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}
	</script>
	<script>
		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('elimina');
				//eli.value=elimina;
				vvend.value = variable;
				document.form2.submit();
			}
		}
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		// function guardar()
		// {

		// if (document.form2.fecha.value!='' && document.form2.concepto.value!='')
		//   {
		// 	if (confirm("Esta Seguro de Guardar"))
		//   	{
		//   	document.form2.oculto.value=2;
		//   	document.form2.submit();
		//   	}
		//   }
		//   else{
		//   alert('Faltan datos para completar el registro');
		//   	document.form2.fecha.focus();
		//   	document.form2.fecha.select();
		//   }
		// }
		// 
	</script>
	<script>
		function pdf() {
			document.form2.action = "teso-pdfnotasbancarias.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<script language="JavaScript1.2">
		function adelante() {
			// alert("adelante"+document.form2.ncomp.value+" max:"+document.form2.maximo.value);
			//document.form2.oculto.value=2;
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				//document.form2.agregadet.value='';
				//document.form2.elimina.value='';
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				document.form2.action = "teso-notasbancariasppal_div.php";
				document.form2.submit();
			}
		}
	</script>
	<script language="JavaScript1.2">
		function atrasc() {
			//alert("atras"+document.form2.ncomp.value);
			//document.form2.oculto.value=2;
			if (document.form2.ncomp.value > 1) {
				document.form2.oculto.value = 1;
				//document.form2.agregadet.value='';
				//document.form2.elimina.value='';
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				document.form2.action = "teso-notasbancariasppal_div.php";
				document.form2.submit();
			}
		}
	</script>
	<script language="JavaScript1.2">
		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('idcomp').value;
			location.href = "teso-buscanotasbancarias.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function validar2() {
			//   alert("Balance Descuadrado");
			document.form2.oculto.value = 1;
			document.form2.ncomp.value = document.form2.idcomp.value;

			//document.form2.agregadet.value='';
			//document.form2.elimina.value='';
			document.form2.action = "teso-notasbancariasppal_div.php";
			document.form2.submit();
		}

		function copiarconcepto() {
			var concepto = $("#concepto").val();
			$("#conceptoh").val(concepto);
			//alert("ff");
		}
	</script>
	<script>
		function agregardetalle() {

			if (document.form2.numero.value != "" && document.form2.banco.value != "" && document.form2.valor.value != "" && document.form2.valor.value >= 0 && document.form2.gastobancario.value != "") {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else { //alert("Falta informacion para poder Agregar");
				swal("SPID", "Falta informacion para poder Agregar", "warning", "Aceptar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				document.form2.submit();
			}
		}

		function guardar() {
			var concepto = $("#concepto").val();
			var conceptoh = $("#conceptoh").val();
			if (concepto === conceptoh) {
				swal("SPID", "Por favor modifique el concepto de reversión", "error");
			} else {
				// alert("b: ");
				var validacion01 = document.getElementById('concepto').value;
				// alert("Concepto"+validacion01);
				if ($("#fecha").val() != '' && validacion01.trim() != '' && document.getElementById('concepto').value != "") {
					//    alert("dddddd ");
					despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
				} else {
					despliegamodalm('visible', '2', 'Falta informacion para Crear la Cuenta');
				}
			}

		}

		function pdf() {
			document.form2.action = "teso-pdfnotasbancarias.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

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
			// $("#tipomovimiento").val("401");
			//document.location.href = "teso-notasbancariasppal_div.php";		
			$("#tipomovimiento").val("401");
			validarsel();
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
			}
		}

		function despliegamodal2(_valor, _nomve, _vaux) {

			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {

				if (_nomve == '1') {
					document.getElementById('ventana2').src = "cuentasbancarias-ventana02.php?tipoc=D&obj01=banco&obj02=nbanco&obj03=&obj04=cb&obj05=ct";
				}
				if (_nomve == '2') {
					document.getElementById('ventana2').src = "registro-ventana04.php?vigencia=" + _vaux;

				}
			}

		}
	</script>
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/sweetalert.css" rel="stylesheet" type="text/css" />

	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 22 * (int) $totreg;
	?>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-notasbancariasppal_div.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscanotasbancarias.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$linkbd = conectar_bd();
			$vigencia = date('Y');
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;
			?>
			<form name="form2" method="post" action="">
				<?php
				$_POST['totregs'] = $totreg;
				?>
				<div>

					<div class="inicio" style="padding: .35em .625em .75em; margin: 0 2px; border: 1px solid #c0c0c0;">
						<label for="tipomovimiento" style="padding: .4em .8em .9em; margin: 0 .5px; color:#035738;">Tipo Documento:</label>
						<select name="tipomovimiento" id="tipomovimiento" onKeyUp="return tabular(event,this)" onChange="validarsel()" style="width:20%;">
							<option>Seleccione Tipo Movimiento</option>
							<?php
							$user = $_SESSION['cedulausu'];
							$sql = "SELECT * from permisos_movimientos WHERE usuario='$user' AND estado='T' ";
							$res = mysql_query($sql, $linkbd);
							$num = mysql_num_rows($res);
							if ($num == 1) {
								$sqlr = "select * from tipo_movdocumentos where estado='S' and modulo=4 AND (id='2' OR id='4')";
								$resp = mysql_query($sqlr, $linkbd);
								while ($row = mysql_fetch_row($resp)) {
									if ($_POST['tipomovimiento'] == $row[0] . $row[1]) {
										echo "<option value='$row[0]$row[1]' SELECTED >$row[0]$row[1]-$row[2]</option>";
									} else {
										echo "<option value='$row[0]$row[1]'>$row[0]$row[1]-$row[2]</option>";
									}
								}
							} else {
								$sql = "SELECT codmov,tipomov from permisos_movimientos WHERE usuario='$user' AND estado='S' AND modulo='4' AND transaccion='TPB' ";
								$res = mysql_query($sql, $linkbd);
								while ($row = mysql_fetch_row($res)) {
									if ($_POST['tipomovimiento'] == $row[0]) {
										echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
									} else {
										echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
									}
								}
							}

							?>
						</select>

					</div>
					<div id="notabandiv">
						<?php
						if ($_POST["tipomovimiento"] == "201")
							include("teso-notabancaria_div.php");
						if ($_POST["tipomovimiento"] == "401")
							include("teso-editanotasbancarias_div.php");
						?>
					</div>
					<div id="bgventanamodal2">
						<div id="ventanamodal2">
							<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
							</IFRAME>
						</div>
					</div>
			</form>
			</div>

	</div>
	</div>
</body>

</html>