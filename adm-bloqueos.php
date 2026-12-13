<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
require 'Helpers/HelperVarios.php';
require 'Librerias/core/Helpers.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "adm-bloqueos.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Administración</title>
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="favicon.ico" rel="shortcut icon" />
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function checktodos() {
			cali = document.getElementsByName('bloqueados[]');
			for (var i = 0; i < cali.length; i++) {
				if (document.getElementById("todos").checked == true) {
					cali.item(i).checked = true;
					document.getElementById("todos").value = 1;
				} else {
					cali.item(i).checked = false;
					document.getElementById("todos").value = 0;
				}
			}
		}

		function guardar() {
			Swal.fire({
				icon: 'question',
				title: '¿Seguro que quieres guardar la información?',
				showDenyButton: true,
				confirmButtonText: 'Guardar',
				confirmButtonColor: '#01CC42',
				denyButtonText: 'Cancelar',
				denyButtonColor: '#FF121A',
			}).then(
				(result) => {
					if (result.isConfirmed) {
						document.form2.oculto.value = 2;
						document.form2.submit();
					} else if (result.isDenied) {
						Swal.fire({
							icon: 'info',
							title: 'No se guardo la información',
							confirmButtonText: 'Continuar',
							confirmButtonColor: '#FF121A',
							timer: 2500
						});
					}
				}
			)
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'adm']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'adm']); ?>

	<span id="todastablas2"></span>
	<tr>
		<?php
		$data['botones'] = [
			"nuevo" => ["mostrar" => checkPermisoLegacy("w"), "evento" => "onclick", "funcion" => "document.form2.submit();"],
			"guardar" => ["mostrar" => checkPermisoLegacy("w", "adm-bloqueos"), "evento" => "onclick", "funcion" => "guardar()"],
			"ventana" => ["mostrar" => true],
			"duplicar_ventana" => ["mostrar" => true, "url" => URL_LEGACY . "/adm-bloqueos"],
		];
		getTemplateLegacy('navButtons', $data);
		?>
	</tr>
	<form name="form2" method="post" action="">
		<?php
			if (!$_POST['oculto']) {
				$sqlr = "SELECT valor_inicial,valor_final FROM dominios WHERE nombre_dominio = 'FECHA_LIMITE_MODIFICA_DOC'";
				$resp = mysqli_query($linkbd, $sqlr);
				$fila = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
				preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $fila[0], $fecha);
				$fechaf = "$fecha[3]/$fecha[2]/$fecha[1]";
				$_POST['nfecha1'] = $_POST['fecha'] = $fechaf;
				$_POST['nvigencia1'] = $_POST['ages'] = $fila[1];
				$chekt = "  ";
			}
			$sqlr = "SELECT * FROM parametros WHERE estado = 'S'";
			$res = mysqli_query($linkbd, $sqlr);
			while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$_POST['vigenciaact'] = $r[1];
			}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="4">:: Bloqueos </td>
				<td class="cerrar" style="width:7%" onClick="location.href='adm-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="textonew01" style="width:3.5cm;">:&middot; Fecha General:</td>
				<td style="width:20%;">
					<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off" onChange="" readonly>
				</td>
				<td class="textonew01" style="width:5cm;">:&middot; Vigencia Trabajo Gral:</td>
				<td>
					<select name="ages">
						<option value="">Seleccione...</option>
						<?php
						for ($x = (\App\LegacyNumber::of($_POST['vigenciaact']) - 20); $x <= (\App\LegacyNumber::of($_POST['vigenciaact']) + 5); $x++) {

							if ($_POST['ages'] == $x) {
								echo "<option value='$x' SELECTED>$x</option>";
							} else {
								echo "<option value='$x'>$x</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
		</table>

		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="nfecha1" id="nfecha1" value="<?php echo $_POST['nfecha1'] ?>">
		<input type="hidden" name="nvigencia1" id="nvigencia1" value="<?php echo $_POST['nvigencia1'] ?>">
		<?php
		$oculto = $_POST['oculto'];
		if ($_POST['oculto'] == '2') {
			$cambios = 0;
			$tam = 0;
			if ($_POST['ages'] != $_POST['nvigencia1']) {
				$sqlr = "UPDATE dominios SET valor_final = '{$_POST['ages']}' WHERE nombre_dominio = 'FECHA_LIMITE_MODIFICA_DOC'";
				mysqli_query($linkbd, $sqlr);
				cargartrazas('adm', 'dominios', 'editar', '', '0', '0', $_POST['ages'], '', $sqlr);
				$cambios = 1;
			}
			if ($_POST['fecha'] != $_POST['nfecha1']) {				
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fechas);
				$fechan = "$fechas[3]-$fechas[2]-$fechas[1]";
				$sqlr = "UPDATE dominios SET valor_inicial = '$fechan' WHERE nombre_dominio = 'FECHA_LIMITE_MODIFICA_DOC'";
				mysqli_query($linkbd, $sqlr);
				cargartrazas('adm', 'dominios', 'editar', '', '0', '0', $_POST['ages'], '', $sqlr);
				$cambios = 1;
			}
			$infoDetalle = [];
			$tam = count((array) $_POST['id']);
			for ($x = 0; $x < $tam; $x++) {
				$fechad = '';
				if (!esta_en_array($_POST['bloqueados'], $_POST['id'][$x])) {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechau'][$x], $fechas);
					$fechad = "$fechas[3]-$fechas[2]-$fechas[1]";
					$vigusu = $_POST['vigt'][$x];
				} else {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fechas);
					$fechad = "$fechas[3]-$fechas[2]-$fechas[1]";
					$vigusu = $_POST['ages'];
				}
				
				$cambiaVigencia = ($_POST['nvigencia'][$x] != $vigusu);
				$cambiaFecha    = ($_POST['nfecha'][$x]  != $fechad);

				$sqlr = '';

				if ($cambiaVigencia && $cambiaFecha) {
					$sqlr = "UPDATE dominios 
							SET tipo = '$vigusu', valor_final = '$fechad' 
							WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC' 
							AND valor_inicial = '{$_POST['id'][$x]}'";
				} 
				elseif ($cambiaVigencia) {
					$sqlr = "UPDATE dominios 
							SET tipo = '$vigusu' 
							WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC' 
							AND valor_inicial = '{$_POST['id'][$x]}'";
				} 
				elseif ($cambiaFecha) {
					$sqlr = "UPDATE dominios 
							SET valor_final = '$fechad' 
							WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC' 
							AND valor_inicial = '{$_POST['id'][$x]}'";
				}

				if ($sqlr !== '') {
					mysqli_query($linkbd, $sqlr);
					cargartrazas('adm', 'dominios', 'editar', $_POST['id'][$x], '0', '0', $vigusu, '', $sqlr);

					$infoDetalle[] = "{$_POST['nombres'][$x]}
						|{$_POST['id'][$x]}
						|{$_POST['usuarios'][$x]}
						|{$_POST['perfil'][$x]}
						|{$fechad}
						|{$vigusu}";

					$cambios = 1;
				}
			}
			if ($cambios > 0) {
				$info = [
						"cabecera"=>[
							"Observación|"."Cambio de fecha de bloqueo de usuarios",
							"Concepto|"."PERMISO_MODIFICA_DOC",

						],
						"detalle"=>[
							"columnas"=> ["Nombre","ocumento","Usuario","Perfil","Fecha Bloqueo","Vigencia Trabajo Ppto"],
							"contenido"=>$infoDetalle,
						]
					];
				HelperVarios::auditoria('', 'editar',"Bloqueo vigencia usuarios",$info);
				
				echo "
						<script>
							Swal.fire({
								icon: 'success',
								title: 'Se ha Actualizado las Fechas de Bloqueo',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 3000
							});
						</script>";
			} else {
				echo "
						<script>
							Swal.fire({
								icon: 'error',
								title: 'Error!',
								text: 'No se ha Actualizado por que no se digitaron cambios',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						</script>";
			}
		}
		?>
		<table class='tablamv'>
			<thead>
				<tr>
					<th class="titulos" colspan="8">:: Usuarios </td>
				</tr>
				<tr>
					<th class="titulosnew00" style="width:3%;">Id</th>
					<th class="titulosnew00" style="width:20%;">Nombre</th>
					<th class="titulosnew00" style="width:10%;">Documento</th>
					<th class="titulosnew00" style="width:10%;">Usuario</th>
					<th class="titulosnew00" style="width:15%;">Perfil</th>
					<th class="titulosnew00" style="width:15%;">Fecha Bloqueo</th>
					<th class="titulosnew00" style="width:15%;">Vigencia Trabajo Ppto</th>
					<th class="titulosnew00">Bloqueo Gral<input id="todos" type="checkbox" name="todos" value="1" onClick="checktodos()" <?php echo $chekt;  ?>></th>
				</tr>
			</thead>
			<tbody style="height:53vh !important;">
				<?php
					$sqlr = "SELECT dom.valor_inicial, 
					dom.descripcion_valor, 
					dom.valor_final, 
					usu.usu_usu, 
					rol.nom_rol, 
					dom.tipo 
					FROM usuarios AS usu 
					INNER JOIN dominios AS dom
						ON dom.valor_inicial = usu.cc_usu
					INNER JOIN roles AS rol
						ON usu.id_rol = rol.id_rol
					WHERE dom.nombre_dominio = 'PERMISO_MODIFICA_DOC'";
				$resp = mysqli_query($linkbd, $sqlr);
				$i = 1;
				$idf = 1198971546;
				$co = "saludo1";
				$co2 = "saludo2";
				while ($r = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
					$idf += 1;
					preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $r[2], $fecha);
					$fechab = "$fecha[3]/$fecha[2]/$fecha[1]";
					$chk = " ";
					$vig = $r[5];
					if (esta_en_array($_POST['bloqueados'], $r[0]) || !$_POST['oculto']) {
						$chk = "  ";
					}
					echo "
							
							<input type='hidden' name='id[]' value='$r[0]'>
							<input type='hidden' name='nombres[]' value='$r[1]'>
							<input type='hidden' name='usuarios[]' value='$r[3]'>
							<input type='hidden' name='perfil[]' value='$r[4]'>
							<input type='hidden' name='nvigencia[]' value='$r[5]'>
							<input type='hidden' name='nfecha[]' value='$fechab'>
							<tr class='$co'>
								<td style='width:3%;'>$i</td>
								<td style='width:20%;'>$r[1]</td>
								<td style='width:10%;'>$r[0]</td>
								<td style='width:10%;'>$r[3]</td>
								<td style='width:15%;'>$r[4]</td>
								<td style='width:15%;text-align:Center;'><input name='fechau[]' type='text' value='$fechab' maxlength='10' onKeyPress='javascript:return solonumeros(event)' onKeyUp='return tabular(event,this)'  id='fc_" . $idf . "' onKeyDown='mascara(this,//,patron,true)' title='DD/MM/YYYY' class='colordobleclik' autocomplete='off' onChange='' onDblClick=\"displayCalendarFor('fc_$idf');\" readonly></td>
								<td style='width:15%;text-align:Center;'>
									<select name='vigt[]'>
										<option value=''>Seleccione...</option>";
					for ($x = (\App\LegacyNumber::of($_POST['vigenciaact']) - 20); $x <= (\App\LegacyNumber::of($_POST['vigenciaact']) + 5); $x++) {
						if ($vig == $x) {
							echo "<option value='$x' SELECTED>$x</option>";
						} else {
							echo "<option value='$x'>$x</option>";
						}
					}
					echo "
								</td>";
					echo "
								<td style='text-align:Center;'><input type='checkbox' name='bloqueados[]' value='$r[0]' " . $chk . "></td>
							</tr>";
					$i += 1;
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
				?>
			</tbody>
		</table>
	</form>
	</div>
	</div>
</body>

</html>