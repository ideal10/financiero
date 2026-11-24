<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo file_exists('css/programas.js') ? filemtime('css/programas.js') : ''; ?>"></script>
	<link href="css/style.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
	<script>
		function excell() {
			document.form2.action = "ccp-reportegastosinversionsectorexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php
	titlepag();
	function nombresector($sector)
	{
		$linkbd = conectar_v7();
		$sql = "SELECT MAX(version) FROM ccpetsectores";
		$res = mysqli_query($linkbd, $sql);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$vermax = $row[0];
		$sql = "SELECT nombre FROM ccpetsectores WHERE codigo='$sector' AND version='$vermax'";
		$res = mysqli_query($linkbd, $sql);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		return ($row[0]);
	}
	function nombrefuente($fuente)
	{
		$linkbd = conectar_v7();
		$sql = "SELECT MAX(version) FROM ccpet_fuentes";
		$res = mysqli_query($linkbd, $sql);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$vermax = $row[0];
		$sql = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id='$fuente' AND version='$vermax'";
		$res = mysqli_query($linkbd, $sql);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		return ($row[0]);
	}
	function nombreproyecto($proyecto)
	{
		$linkbd = conectar_v7();
		$sql = "SELECT nombre FROM ccpproyectospresupuesto WHERE id='$proyecto'";
		$res = mysqli_query($linkbd, $sql);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		return ($row[0]);
	}
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='ccp-reportegastosinversionsector.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick='excell()' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='ccp-reportegastosinversion.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="">
		<input type="hidden" name="iddeshff" id="iddeshff" value="<?php echo $_POST['iddeshff'] ?? ''; ?>" />
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="5">.: Sector:</td>
				<td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3cm;">Numero:</td>
				<td style="width:20%;"><input type="search" style="width:100%; height:30px;" name="numero" id="numero" value="<?php echo $_POST['numero'] ?? ''; ?>" /></td>
				<td style="padding-bottom:0px" colspan="2"><em class="botonflecha" onClick="document.form2.submit();">Buscar</em></td>
				<td colspan="2"></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<div class="subpantalla" style="height:64.5%; width:99.6%; overflow-x:hidden;">
			<?php
			if (!empty($_POST['numero'])) {
				$crit1 = "WHERE sector like '" . $_POST['numero'] . "'";
			} else {
				$crit1 = " ";
			}
			$sqlr = "SELECT sector,codproyecto FROM ccpproyectospresupuesto_productos $crit1 GROUP BY sector DESC";
			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
			$con = 1;
			$listantr = [];
			$listasector = [];
			$listaproyecto = [];
			$listafuente = [];
			$listarubro = [];
			$listacsf = [];
			$listassf = [];
			$listasumcsf = [];
			$listasumssf = [];
			echo "
					<table class='inicio' align='center'>
						<tr>
							<td colspan='9' class='titulos'>.: Resultados Busqueda:</td>
						</tr>
						<tr><td colspan='9'>Vacaciones Encontradas: $ntr</td></tr>
						<tr>
							<td class='titulos2' style='width:5%'>No</td>
							<td class='titulos2' >Sector</td>
							<td class='titulos2' >Proyecto</td>
							<td class='titulos2' >Fuente</td>
							<td class='titulos2' >Rubro</td>
							<td class='titulos2'>Valor CSF</td>
							<td class='titulos2'>Valor SSF</td>
							<td class='titulos2'>Valor Total CSF</td>
							<td class='titulos2'>Valor Total SSF</td>
						</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$sumcsf = $sumssf = 0;
				$nomsector = nombresector($row[0]);
				$sqlr2 = "
						SELECT DISTINCT (T1.id),T1.valorcsf,T1.valorssf,T1.rubro,T1.id_fuente,T1.codproyecto
						FROM ccpproyectospresupuesto_presupuesto AS T1
						INNER JOIN ccpproyectospresupuesto_productos AS T2
						ON T2.codproyecto=T1.codproyecto AND T2.sector='$row[0]'
						ORDER BY T1.codproyecto";
				$resp2 = mysqli_query($linkbd, $sqlr2);
				$ntr2 = $resp2 instanceof \mysqli_result ? mysqli_num_rows($resp2) : null;
				if ($ntr2 == 0) {
					$nrow = $listantr[] = 1;
				} else {
					$nrow = $listantr[] = $ntr2;
				}
				$bandera = 1;
				$nomfuente = "";
				if ($ntr2 != 0) {
					while ($row2 = $resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null) {
						$nomfuente = nombrefuente($row2[4]);
						$nomproyecto = nombreproyecto($row2[5]);
						if ($bandera == 1) {
							$sqlr3 = "
									SELECT DISTINCT (T1.id),T1.valorcsf,T1.valorssf
									FROM ccpproyectospresupuesto_presupuesto AS T1
									INNER JOIN ccpproyectospresupuesto_productos AS T2
									ON T2.codproyecto=T1.codproyecto AND T2.sector='$row[0]'
									ORDER BY T1.codproyecto";
							$resp3 = mysqli_query($linkbd, $sqlr3);
							while ($row3 = $resp3 instanceof \mysqli_result ? mysqli_fetch_row($resp3) : null) {
								$sumcsf += $row3[1];
								$sumssf += $row3[2];
							}
							$listasector[] = "$row[0] - $nomsector";
							$listaproyecto[] = "$row2[5] - $nomproyecto";
							$listafuente[] = "$row2[4] - $nomfuente";
							$listarubro[] = $row2[3];
							$listacsf[] = $row2[1];
							$listassf[] = $row2[2];
							$listasumcsf[] = $sumcsf;
							$listasumssf[] = $sumssf;
							echo "
									<tr class='$iter'>
										<td rowspan='$nrow'>$con</td>
										<td rowspan='$nrow'>$row[0] - $nomsector</td>
										<td>$row2[5] - $nomproyecto</td>
										<td>$row2[4] - $nomfuente</td>
										<td>$row2[3]</td>
										<td style='text-align:right;'>$$row2[1]</td>
										<td style='text-align:right;'>$$row2[2]</td>
										<td rowspan='$nrow' style='text-align:right;'>$" . number_format((float) ($sumcsf ?? 0), 0, ',', '.') . "</td>
										<td rowspan='$nrow' style='text-align:right;'>$" . number_format((float) ($sumssf ?? 0), 0, ',', '.') . "</td>
									</tr>";
							$bandera = 0;
						} else {
							$listaproyecto[] = "$row2[5] - $nomproyecto";
							$listafuente[] = "$row2[4] - $nomfuente";
							$listarubro[] = $row2[3];
							$listacsf[] = $row2[1];
							$listassf[] = $row2[2];
							echo "
									<tr class='$iter'>
										<td>$row2[5] - $nomproyecto</td>
										<td>$row2[4] - $nomfuente</td>
										<td>$row2[3]</td>
										<td style='text-align:right;'>$" . number_format((float) ($row2[1] ?? 0), 0, ',', '.') . "</td>
										<td style='text-align:right;'>$" . number_format((float) ($row2[2] ?? 0), 0, ',', '.') . "</td>
									</tr>";
						}
					}
				} else {
					$listasector[] = "$row[0] - $nomsector";
					$listaproyecto[] = "---";
					$listafuente[] = "---";
					$listarubro[] = "---";
					$listacsf[] = 0;
					$listassf[] = 0;
					$listasumcsf[] = 0;
					$listasumssf[] = 0;
					echo "
							<tr class='$iter'>
								<td rowspan='$nrow'>$con</td>
								<td rowspan='$nrow'>$row[0] - $nomsector</td>
								<td>---</td>
								<td>---</td>
								<td>---</td>
								<td style='text-align:right;'>$" . number_format(0, 0, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format(0, 0, ',', '.') . "</td>
								<td rowspan='$nrow' style='text-align:right;'>$" . number_format(0, 0, ',', '.') . "</td>
								<td rowspan='$nrow' style='text-align:right;'>$" . number_format(0, 0, ',', '.') . "</td>
							</tr>";
				}
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
				$con++;
			}
			echo "
					</table>
					<input type='hidden' name='lista_ntr' value='" . serialize($listantr) . "'/>
					<input type='hidden' name='lista_sector' value='" . serialize($listasector) . "'/>
					<input type='hidden' name='lista_proyecto' value='" . serialize($listaproyecto) . "'/>
					<input type='hidden' name='lista_fuente' value='" . serialize($listafuente) . "'/>
					<input type='hidden' name='lista_rubro' value='" . serialize($listarubro) . "'/>
					<input type='hidden' name='lista_csf' value='" . serialize($listacsf) . "'/>
					<input type='hidden' name='lista_ssf' value='" . serialize($listassf) . "'/>
					<input type='hidden' name='lista_sumcsf' value='" . serialize($listasumcsf) . "'/>
					<input type='hidden' name='lista_sumssf' value='" . serialize($listasumssf) . "'/>
					";
			?>
		</div>
	</form>
	</div>
	</div>
</body>

</html>