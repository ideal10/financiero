<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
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
		function validar() {
			document.form2.oculto.value = 3;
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
		function guardar() {

			if (document.form2.fecha.value != '' && document.form2.concepto.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}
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
				document.form2.action = "teso-editanotasbancarias.php";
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
				document.form2.action = "teso-editanotasbancarias.php";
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
			document.form2.action = "teso-editanotasbancarias.php";
			document.form2.submit();
		}
	</script>
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />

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
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-notasbancarias.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
				if ($_POST['oculto'] == "") {
					//$_POST["tipomovimientov"]="201";
					$sqlr = "select max(id_notaban) from tesonotasbancarias_cab";
					$cont = 0;
					$resp = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($resp)) {
						$_POST['maximo'] = $row[0];
						$_POST['ncomp'] = $_POST['maximo'];
						$_POST['idcomp'] = $_POST['ncomp'];
						if ($_GET['idr'] != "") {
							$_POST['idcomp'] = $_GET['idr'];
							$_POST['ncomp'] = $_POST['idcomp'];
						}
						// $cont=$cont+1;
					}
				}
				if (($_POST['oculto'] != 2 && ($_POST['oculto'] == 1 || $_POST['oculto'] == "")) && ($_POST['elimina'] == '' && $_POST['agregadet'] != '1')) {
					//echo "oculto:".$_POST[oculto]." Elimina:".$_POST[elimina]."  agrega:".$_POST[agregadet];
					$_POST['dccs'] = [];
					$_POST['ddocban'] = [];
					$_POST['dcts'] = [];
					$_POST['dbancos'] = [];
					$_POST['dgbancarios'] = [];
					$_POST['dngbancarios'] = [];
					$_POST['dnbancos'] = [];
					$_POST['dcbs'] = [];
					$_POST['dvalores'] = [];
					$_POST['drps'] = [];
					$_POST['drubros'] = [];
					$sqlr = "select *from tesonotasbancarias_cab left join tesonotasbancarias_det on  tesonotasbancarias_cab.id_notaban=tesonotasbancarias_det.id_notabancab where tesonotasbancarias_cab.id_notaban=$_POST[idcomp] and tesonotasbancarias_cab.tipo_mov='" . $_POST["tipomovimientov"] . "'";
					//echo $sqlr;
					$cont = 0;
					$resp = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($resp)) {
						$_POST['idcomp'] = $row[0];
						$_POST['concepto'] = $row[5];
						$_POST['estadoc'] = $row[4];
						$_POST['fecha'] = $row[2];
						preg_match("#([0-9]{2,4})-([0-9]{1,2})-([0-9]{1,2})#", $_POST['fecha'], $fecha);
						$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
						$_POST['fecha'] = $fechaf;
						$_POST['dccs'][] = $row[12];
						$_POST['ddocban'][] = $row[11];
						$_POST['dcts'][] = $row[14];
						$ctaconban = buscabancocn($row[13], $row[14]);
						$_POST['dbancos'][] = $ctaconban;
						$_POST['dgbancarios'][] = $row[15];
						$_POST['dngbancarios'][] = $row[15] . " - " . buscagastoban($row[15]);
						$_POST['dnbancos'][] = buscatercero($row[14]);
						$_POST['dcbs'][] = $row[13];
						$_POST['dvalores'][] = $row[17];
						$_POST['cuenta'] = $row[11];
						$_POST['ncuenta'] = buscacuentapres($row[11], 2);
						$_POST['vigencia'] = $row[3];
						$_POST['drps'][] = $row[19];
						$_POST['drubros'][] = $row[20];
						$cont = $cont + 1;
					}
				}
				/* $sqlr="select *from tesonotasbancarias_cab where tesonotasbancarias_cab.id_notaban=$_GET[idr]";
$_POST[ids]=$_GET[is];
//echo $sqlr;
 $cont=0;
 	$resp = mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($resp))
	{	 $_POST[idcomp]=$row[0];
		 $_POST[concepto]=$row[5]; 
		 $_POST[fecha]=$row[2]; 		 	
		  	ereg( "([0-9]{2,4})-([0-9]{1,2})-([0-9]{1,2})", $_POST[fecha],$fecha);
	$fechaf=$fecha[3]."/".$fecha[2]."/".$fecha[1];
	$_POST[vigencia]=$row[3];
	 $_POST[fecha]=$fechaf;

   }
}*/
				?>
				<div>
					<div class="inicio" style="padding: .35em .625em .75em; margin: 0 2px; border: 1px solid #c0c0c0;">
						<label for="tipomovimiento" style="padding: .4em .8em .9em; margin: 0 .5px; color:#035738;">Tipo Documento:</label>
						<select name="tipomovimiento" id="tipomovimiento" onKeyUp="return tabular(event,this)" onChange="validar()" style="width:20%;">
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
				</div>

				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="5"> Nota Bancaria </td>
						<td style="width:7%" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>

						<td style="width:10%;">

					<tr>
						<td style="width:2.5cm" class="saludo1">Numero Comp:</td>
						<td style="width:25%">
							<a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
							<input name="idcomp" id="idcomp" type="text" style="width:30%" value="<?php echo $_POST['idcomp'] ?>" onBlur='validar2()'>
							<input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
							<a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
							<input type="hidden" value="a" name="atras">
							<input type="hidden" value="s" name="siguiente">
							<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
							<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
							<input name="vigencia" style="width:30%" type="text" value="<?php echo $_POST['vigencia'] ?>" readonly>
							<select name="tipomovimientov" id="tipomovimientov" onKeyUp="return tabular(event,this)" onChange="validar2()" style="width:20%;">
								<?php
								$user = $_SESSION['cedulausu'];
								$sql = "SELECT tesonotasbancarias_cab.tipo_mov from tesonotasbancarias_cab  where tesonotasbancarias_cab.id_notaban=$_POST[idcomp]";
								$res = mysql_query($sql, $linkbd);

								while ($row = mysql_fetch_row($res)) {
									if ($_POST['tipomovimientov'] == $row[0]) {
										echo "<option value='$row[0]' SELECTED >$row[0]</option>";
									} else {
										echo "<option value='$row[0]'>$row[0]</option>";
									}
								}


								?>
							</select>
						</td>

						<td style="width:2.5cm" class="saludo1">Fecha:</td>
						<td style="width:32%">
							<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" style="width:34%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
						</td>

					</tr>
					<tr>
						<td class="saludo1">Concepto Nota:</td>
						<td colspan="3">
							<input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" style="width:100%" onKeyUp="return tabular(event,this)">
						</td>
					</tr>


				</table>

				<div class="subpantallac4" style="height:48.5%; width:99.6%; overflow-x:hidden;">
					<table class="inicio">
						<tr>
							<td colspan="9" class="titulos">Detalle Gastos Bancarios</td>
						</tr>
						<tr>
							<td class="titulos2">CC</td>
							<td class="titulos2">Doc Bancario</td>
							<td class="titulos2">Cuenta Bancaria</td>
							<td class="titulos2">Banco</td>
							<td class="titulos2">Gasto Bancario</td>
							<td class="titulos2">Valor</td>
							<td class="titulos2">RP/Compromiso</td>
							<td class="titulos2">Rubro</td>
							<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='elimina' id='elimina'><input type="hidden" id="comp" name="comp" value="<?php echo $_POST['comp'] ?>"><input name="oculto" type="hidden" id="oculto" value="1"></td>
						</tr>
						<?php
						if ($_POST['elimina'] != '') {
							//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
							$posi = $_POST['elimina'];
							unset($_POST['dccs'][$posi]);
							unset($_POST['ddocban'][$posi]);
							unset($_POST['dbancos'][$posi]);
							unset($_POST['dnbancos'][$posi]);
							unset($_POST['dgbancarios'][$posi]);
							unset($_POST['dngbancarios'][$posi]);
							unset($_POST['dcbs'][$posi]);
							unset($_POST['dcts'][$posi]);
							unset($_POST['dvalores'][$posi]);
							unset($_POST['drps'][$posi]);
							unset($_POST['drubros'][$posi]);
							$_POST['dccs'] = is_array($_POST['dccs']) ? array_values($_POST['dccs']) : null;
							$_POST['ddocban'] = is_array($_POST['ddocban']) ? array_values($_POST['ddocban']) : null;
							$_POST['dbancos'] = is_array($_POST['dbancos']) ? array_values($_POST['dbancos']) : null;
							$_POST['dnbancos'] = is_array($_POST['dnbancos']) ? array_values($_POST['dnbancos']) : null;
							$_POST['dgbancarios'] = is_array($_POST['dgbancarios']) ? array_values($_POST['dgbancarios']) : null;
							$_POST['dngbancarios'] = is_array($_POST['dngbancarios']) ? array_values($_POST['dngbancarios']) : null;
							$_POST['dcbs'] = is_array($_POST['dcbs']) ? array_values($_POST['dcbs']) : null;
							$_POST['dcts'] = is_array($_POST['dcts']) ? array_values($_POST['dcts']) : null;
							$_POST['dvalores'] = is_array($_POST['dvalores']) ? array_values($_POST['dvalores']) : null;
							$_POST['drps'] = is_array($_POST['drps']) ? array_values($_POST['drps']) : null;
							$_POST['drubros'] = is_array($_POST['drubros']) ? array_values($_POST['drubros']) : null;
						}
						if ($_POST['agregadet'] == '1') {
							$_POST['dccs'][] = $_POST['cc'];
							$_POST['ddocban'][] = $_POST['numero'];
							$_POST['dbancos'][] = $_POST['banco'];
							$_POST['dnbancos'][] = $_POST['nbanco'];
							$_POST['dgbancarios'][] = $_POST['gastobancario'];
							$_POST['dngbancarios'][] = $_POST['ngastobancario'];
							$_POST['dcbs'][] = $_POST['cb'];
							$_POST['dcts'][] = $_POST['ct'];
							$_POST['dvalores'][] = $_POST['valor'];
							$_POST['drps'][] = $_POST['rp'];
							$_POST['drubros'][] = $_POST['rubros'];
							$_POST['agregadet'] = 0;
						?>
							<script>
								//document.form2.cuenta.focus();	
								document.form2.banco.value = "";
								document.form2.nbanco.value = "";
								document.form2.cb.value = "";
								document.form2.valor.value = "";
								document.form2.numero.value = "";
								document.form2.numero.select();
								document.form2.numero.focus();
							</script>
						<?php
						}
						$_POST['totalc'] = 0;
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						for ($x = 0; $x < count((array) $_POST['dbancos']); $x++) {
							echo "
			<input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='hidden'/>
			
			<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor; this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\">
		 		<td>
					<input name='dccs[]' value='" . $_POST['dccs'][$x] . "' type='text' size='4' readonly class='inpnovisibles'>
				</td>
				<td>
					<input name='ddocban[]' value='" . $_POST['ddocban'][$x] . "' type='text' readonly class='inpnovisibles'>
				</td>
				<td>
					<input name='dcts[]' value='" . $_POST['dcts'][$x] . "' type='hidden' >
					<input name='dbancos[]' value='" . $_POST['dbancos'][$x] . "' type='hidden' >
					<input name='dcbs[]' value='" . $_POST['dcbs'][$x] . "' type='text' size='45' readonly class='inpnovisibles'>
				</td>
				<td>
					<input name='dnbancos[]' value='" . $_POST['dnbancos'][$x] . "' type='text' size='30' readonly class='inpnovisibles'>
				</td>
				<td>
					<input name='dngbancarios[]' value='" . $_POST['dngbancarios'][$x] . "' type='text' size='50' readonly class='inpnovisibles'>
					<input name='dgbancarios[]' value='" . $_POST['dgbancarios'][$x] . "' type='hidden' >
				</td>
				<td>" . number_format((float) ($_POST['dvalores'][$x] ?? 0), 2, ".", ",") . "</td>
				<td>
					<input name='drps[]' value='" . $_POST['drps'][$x] . "' type='text' readonly class='inpnovisibles'>
				</td>
				<td>
					<input name='drubros[]' value='" . $_POST['drubros'][$x] . "' type='text' readonly class='inpnovisibles'>
				</td>
				<td class='saludo2'><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td>
			</tr>";
							$_POST['totalc'] = $_POST['totalc'] + $_POST['dvalores'][$x];
							$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2, ".", ",");
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						$resultado = convertir($_POST['totalc']);
						$_POST['letras'] = $resultado . " Pesos";
						echo "<tr class='$iter' style='text-align:right;font-weight:bold;'>
			<td colspan='4'></td>
			<td>Total</td>
			<td>
				<input name='totalcf' type='hidden' value='$_POST[totalcf]'>
				<input name='totalc' type='hidden' value='$_POST[totalc]'>
				$_POST[totalcf]
			</td>
		</tr>
		<tr class='titulos2'>
			<td>Son:</td>
			<td colspan='8'>
				<input name='letras' type='hidden' value='$_POST[letras]' size='90'>
				$_POST[letras]
			</td>
		</tr>";
						?>
					</table>
				</div>
				<?php
				if ($_POST['oculto'] == '2') {
					$linkbd = conectar_bd();
					$p1 = substr($_POST['fecha'], 0, 2);
					$p2 = substr($_POST['fecha'], 3, 2);
					$p3 = substr($_POST['fecha'], 6, 4);
					$fechaf = $p3 . "-" . $p2 . "-" . $p1;
					$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
					if ($bloq >= 1) {
						//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
						//$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						//*********************CREACION DEL COMPROBANTE CONTABLE ***************************	
						//***busca el consecutivo del comprobante contable
						$consec = 0;
						//***cabecera comprobante
						//echo $_POST[tipomovimientov]." - ".$_POST[tipomovimiento];
						if ($_POST['tipomovimientov'] == '201' and $_POST['tipomovimiento'] == "")
							$esta = 1;
						if ($_POST['tipomovimientov'] == '201' and $_POST['tipomovimiento'] == "401")
							$esta = 0;
						$sqlr = "delete from comprobante_cab where tipo_comp=9 and numerotipo=$_POST[idcomp] ";
						mysql_query($sqlr, $linkbd);
						//echo $sqlr;
						$sqlr = "insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($_POST[idcomp],9,'$fechaf','$_POST[concepto]',0,$_POST[totalc],$_POST[totalc],0,'$esta')";
						mysql_query($sqlr, $linkbd);

						// $sqlr="update comprobante_cab set fecha='$fechaf',concepto='$_POST[concepto]',total=0,total_debito=$_POST[totalc],total_credito=$_POST[totalc],diferencia=0,estado='$esta' where tipo_comp=9 and numerotipo=$_POST[idcomp]";
						//mysql_query($sqlr,$linkbd);
						//	$idcomp=mysql_insert_id();
						//	echo "<input type='hidden' name='ncomp' value='$idcomp'>";
						//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
						$sqlr = "delete from comprobante_det where tipo_comp=9 and numerotipo=$_POST[idcomp] ";

						mysql_query($sqlr, $linkbd);

						//	echo "$sqlr <br>";

						for ($x = 0; $x < count((array) $_POST['dccs']); $x++) {
							//** Busca  Gastos Bancarios ****
							$sqlr = "select tesogastosbancarios_det.*,tesogastosbancarios.tipo from tesogastosbancarios_det,tesogastosbancarios where tesogastosbancarios_det.tipoconce='GB' and tesogastosbancarios_det.modulo='4' and tesogastosbancarios_det.codigo='" . $_POST['dgbancarios'][$x] . "' and tesogastosbancarios_det.estado='S' and tesogastosbancarios_det.vigencia='$vigusu' and tesogastosbancarios_det.codigo=tesogastosbancarios.codigo";
							//	echo "$sqlr";
							$res = mysql_query($sqlr, $linkbd);
							while ($r = mysql_fetch_row($res)) {
								//******Busca el concepto contable de los gastos bancarios
								$sq = "select fechainicial from conceptoscontables_det where codigo='" . $r[2] . "' and modulo='4' and tipo='GB' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
								$re = mysql_query($sq, $linkbd);
								while ($ro = mysql_fetch_assoc($re)) {
									$_POST['fechacausa'] = $ro["fechainicial"];
								}
								$sqlr = "select * from conceptoscontables_det where conceptoscontables_det.codigo='" . $r[2] . "' and conceptoscontables_det.tipo='GB' and conceptoscontables_det.modulo='4' and conceptoscontables_det.cc='" . $_POST['dccs'][$x] . "' and conceptoscontables_det.estado='S' and conceptoscontables_det.fechainicial='" . $_POST['fechacausa'] . "'";
								//echo $sqlr;
								$res2 = mysql_query($sqlr, $linkbd);
								while ($r2 = mysql_fetch_row($res2)) {
									//*****SI ES DE GASTO *****
									if ($r[8] == 'G') {
										//**** NOTA  BANCARIA DETALLE CONTABLE*****
										if ($r2[3] == 'N') {
											if ($r2[6] == 'S') {
												$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('9 $_POST[idcomp]','" . $r2[4] . "','" . $_POST['dcts'][$x] . "','" . $_POST['dccs'][$x] . "','Doc Banco " . $_POST['ddocban'][$x] . "',''," . $_POST['dvalores'][$x] . ",0,'1','" . $vigusu . "')";
												//*** Cuenta BANCO **
												mysql_query($sqlr, $linkbd);
												$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado, vigencia) values ('9 $_POST[idcomp]','" . $_POST['dbancos'][$x] . "','" . $_POST['dcts'][$x] . "','" . $_POST['dccs'][$x] . "','Doc Banco " . $_POST['ddocban'][$x] . "','',''," . $_POST['dvalores'][$x] . ",'1','" . $vigusu . "')";
												mysql_query($sqlr, $linkbd);
											} else {
												$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('9 $_POST[idcomp]','" . $r2[4] . "','" . $_POST['dcts'][$x] . "','" . $_POST['dccs'][$x] . "','Doc Banco " . $_POST['ddocban'][$x] . "','',0," . $_POST['dvalores'][$x] . ",'1','" . $vigusu . "')";
												//*** Cuenta BANCO **
												mysql_query($sqlr, $linkbd);
												$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado, vigencia) values ('9 $_POST[idcomp]','" . $_POST['dbancos'][$x] . "','" . $_POST['dcts'][$x] . "','" . $_POST['dccs'][$x] . "','Doc Banco " . $_POST['ddocban'][$x] . "',''," . $_POST['dvalores'][$x] . ",'','1','" . $vigusu . "')";
												mysql_query($sqlr, $linkbd);
											}
										}
									} //*****FIN GASTO
									//*****SI ES DE INGRESO *****
									if ($r[8] == 'I') {
										//**** NOTA  BANCARIA DETALLE CONTABLE*****
										if ($r2[3] == 'N') {
											$sqlr2 = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('9 $_POST[idcomp]','" . $r2[4] . "','" . $_POST['dcts'][$x] . "','" . $_POST['dccs'][$x] . "','Doc Banco " . $_POST['ddocban'][$x] . "','',0," . $_POST['dvalores'][$x] . ",'1','" . $_POST['vigencia'] . "')";
											//echo "$sqlr2 <br>";
											mysql_query($sqlr2, $linkbd);
											//*** Cuenta BANCO **
											$sqlr2 = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('9 $_POST[idcomp]','" . $_POST['dbancos'][$x] . "','" . $_POST['dcts'][$x] . "','" . $_POST['dccs'][$x] . "','Doc Banco " . $_POST['ddocban'][$x] . "',''," . $_POST['dvalores'][$x] . ",0,'1','" . $_POST['vigencia'] . "')";
											mysql_query($sqlr2, $linkbd);
										}
									} //*****FIN INGRESO	  
								}
							}
						}
						//************ insercion de cabecera consignaciones ************
						if ($_POST['tipomovimientov'] == '201' and $_POST['tipomovimiento'] == "")
							$sqlr = "update tesonotasbancarias_cab set fecha='$fechaf',estado='$_POST[estadoc]',concepto='" . $_POST['concepto'] . "' where id_notaban=$_POST[idcomp] ";
						if ($_POST['tipomovimientov'] == '201' and $_POST['tipomovimiento'] == "401") {
							$sqlr = "insert into tesonotasbancarias_cab (id_notaban,id_comp,fecha,vigencia,estado,concepto,tipo_mov,user) values($_POST[idcomp],0,'$fechaf'," . $_POST['vigencia'] . ",'N','" . $_POST['concepto'] . "','401','" . $_SESSION['nickusu'] . "')";
							mysql_query($sqlr, $linkbd);
							$sqlr = "update tesonotasbancarias_cab set estado='N' where id_notaban=$_POST[idcomp] and tipo_mov='201'";
							mysql_query($sqlr, $linkbd);
						}
						//$idconsig=mysql_insert_id();
						//************** insercion de consignaciones **************
						$sqlr = "select *from tesonotasbancarias_cab where id_notaban=$_POST[idcomp] and tipo_mov='201'";
						$resp = mysql_query($sqlr, $linkbd);
						$row = mysql_fetch_row($resp);
						$idconsig = $_POST['idcomp'];
						//************** insercion de consignaciones **************
						$sqlr = "delete from tesonotasbancarias_det where id_notabancab='$idconsig'";
						mysql_query($sqlr, $linkbd);
						//echo "$sqlr <br>";
						for ($x = 0; $x < count((array) $_POST['dbancos']); $x++) {
							$sqlr = "insert into tesonotasbancarias_det(id_notabancab,fecha,docban,cc,ncuentaban,tercero,gastoban,cheque,valor,estado,rp,rubro) values($_POST[idcomp],'$fechaf','" . $_POST['ddocban'][$x] . "','" . $_POST['dccs'][$x] . "','" . $_POST['dcbs'][$x] . "','" . $_POST['dcts'][$x] . "','" . $_POST['dgbancarios'][$x] . "',''," . $_POST['dvalores'][$x] . ",'S','" . $_POST['drps'][$x] . "','" . $_POST['drubros'][$x] . "')";
							//echo "$sqlr <br>";
							if (!mysql_query($sqlr, $linkbd)) {
								echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
								//	 $e =mysql_error($respquery);
								echo "Ocurri� el siguiente problema:<br>";
								//echo htmlentities($e['message']);
								echo "<pre>";
								///echo htmlentities($e['sqltext']);
								// printf("\n%".($e['offset']+1)."s", "^");
								echo "</pre></center></td></tr></table>";
							} else {
								echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado la Nota Bancaria con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
				?>
								<script>
									document.form2.numero.value = "";
									document.form2.valor.value = 0;
								</script>
				<?php
							}
						}
					} else {
						echo "<div class='inicio'><img src='imagenes\alert.png'> No Tiene los Permisos para Modificar este Documento</div>";
					}
					//****fin if bloqueo  
				}
				?>
			</form>
		</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>