 <?php
	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	$linkbd = conectar_bd();
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
	?>
 <html xmlns="http://www.w3.org/1999/xhtml">

 <head>
 	<meta http-equiv="Content-Type" content="text/html" />
 	<meta http-equiv="X-UA-Compatible" content="IE=9" />
 	<title>IDEAL 10 SAS - Tesoreria</title>

 	<script>
 		function guardar() {
 			var codigo = document.getElementById("codigo").value;
 			var nombre = document.getElementById("nombre").value;
 			if (codigo != "" && nombre != "") {
 				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
 			} else {
 				despliegamodalm('visible', '2', 'Falta informacion para poder guardar');
 			}
 		}

 		function funcionmensaje() {
 			var codigo = document.getElementById("codigo").value;
 			document.location.href = "teso-zonasver.php?cod=" + codigo;
 		}

 		function respuestaconsulta(pregunta) {
 			switch (pregunta) {
 				case "1":
 					document.form2.oculto.value = 2;
 					document.form2.submit();
 					break;
 			}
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


 		function despliegamodal2(_valor, v) {
 			document.getElementById("bgventanamodal2").style.visibility = _valor;
 			if (_valor == "hidden") {
 				document.getElementById('ventana2').src = "";
 				document.form2.submit();
 			} else {
 				if (v == 1) {
 					document.getElementById('ventana2').src = "registro-ventana02.php?vigencia=" + document.form2.vigencia.value;
 				} else if (v == 2) {
 					document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=solicita";
 				} else if (v == 3) {
 					document.getElementById('ventana2').src = "registro-ventana03.php?vigencia=" + document.form2.vigencia.value;
 				}

 			}
 		}
 	</script>

 	<script src="css/programas.js"></script>
 	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
 	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
 	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
 	<style>
 		#map {
 			height: 100%;
 		}

 		.controls {
 			margin-top: 10px;
 			border: 1px solid transparent;
 			border-radius: 2px 0 0 2px;
 			box-sizing: border-box;
 			-moz-box-sizing: border-box;
 			height: 32px;
 			outline: none;
 			box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
 		}

 		#pac-input {
 			background-color: #fff;
 			font-family: Roboto;
 			font-size: 15px;
 			font-weight: 300;
 			margin-left: 12px;
 			padding: 0 11px 0 13px;
 			text-overflow: ellipsis;
 			width: 300px;
 		}

 		#pac-input:focus {
 			border-color: #08ae74;
 		}

 		.pac-container {
 			font-family: Roboto;
 		}

 		#type-selector {
 			color: #fff;
 			background-color: #08ae74;
 			padding: 5px 11px 0px 11px;
 		}

 		#type-selector label {
 			font-family: Roboto;
 			font-size: 13px;
 			font-weight: 300;
 		}

 		#target {
 			width: 345px;
 		}
 	</style>
 	<?php titlepag(); ?>
 </head>

 <body>
 	<div class="d-flex" style="height:100vh">
 	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
 	<div class="w-100 content-display">
 	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

 	<span id="todastablas2"></span>
 		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
 			<div class="d-flex">
 			<button type="button" onclick="location.href='teso-zonas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
 			<button type="button" onclick="location.href='teso-buscazonas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
 		</div>
 			<?php getTemplateLegacy('legacyMenuSearch'); ?>
 		</div>
 	<tr>
 		<td colspan="3" class="tablaprin" align="center">
 			<?php
				$vigencia = date('Y');
				if (isset($_GET['codigo'])) {
					$_POST['codigo'] = $_GET['codigo'];
				}
				if (!empty($_POST['codigo'])) {
					$sql = "SELECT nombre,descripcion FROM zonas WHERE codigo=$_POST[codigo] ";
					$res = mysql_query($sql, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						$_POST['nombre'] = $row[0];
						$_POST['descripcion'] = $row[1];
					}
				}

				?>
 			<?php
				//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
				if (!$_POST['oculto']) {
					$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
					$fec = date("d/m/Y");
					$_POST['vigencia'] = $vigusu;
				}
				?>
 			<form name="form2" method="post" action="teso-zonasver.php">
 				<table class="inicio" align="center">
 					<tr>
 						<td class="titulos" colspan="9">Parametrizacion Zonas</td>
 						<td width="80" class="cerrar"><a href="teso-principal.php"> Cerrar</a></td>
 					</tr>
 					<tr>
 						<td width="10%" class="saludo1">Codigo: </td>
 						<td width="10%"> <input name="codigo" id="codigo" type="text" value="<?php echo $_POST['codigo'] ?>" style="width:90%" onKeyPress="javascript:return solonumeros(event)" readonly> </td>
 						<td width="10%" class="saludo1">Nombre:</td>
 						<td width="15%"> <input name="nombre" id="nombre" type="text" value="<?php echo $_POST['nombre'] ?>" style="width: 90%" /></td>
 						<td width="10%" class="saludo1">Descripcion:</td>
 						<td width="35%"><input name="descripcion" id="descripcion" type="text" value="<?php echo $_POST['descripcion'] ?>" style="width: 90%" placeholder="*** Opcional" /></td>
 					</tr>
 				</table>
 				<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>" />
 				<input id="pac-input" class="controls" type="text" placeholder="Busqueda...">
 				<div id="map"></div>
 			</form>
 			</table>
 			<div id="bgventanamodalm" class="bgventanamodalm">
 				<div id="ventanamodalm" class="ventanamodalm">
 					<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
 					</IFRAME>
 				</div>
 			</div>

 			<?php
				if ($_POST['oculto'] == "2") {
					$sql = "UPDATE zonas SET nombre='$_POST[nombre]',descripcion='$_POST[descripcion]' WHERE codigo=$_POST[codigo] ";
					$res = mysql_query($sql, $linkbd);
					if (!$res) {
						echo "<script>despliegamodalm('visible','2','Error al actualizar el registro'); </script>";
					} else {
						echo "<script>despliegamodalm('visible','2','Se ha actualizado exitosamente la zona'); </script>";
					}
				}

				?>
 			<script>
 				function initAutocomplete() {
 					var map = new google.maps.Map(document.getElementById('map'), {
 						center: {
 							lat: 4.624335,
 							lng: -74.063644
 						},
 						zoom: 7,
 						mapTypeId: 'roadmap'
 					});
 					var input = document.getElementById('pac-input');
 					var searchBox = new google.maps.places.SearchBox(input);
 					map.controls[google.maps.ControlPosition.TOP_LEFT].push(input);
 					map.addListener('bounds_changed', function() {
 						searchBox.setBounds(map.getBounds());
 					});
 					var markers = [];
 					searchBox.addListener('places_changed', function() {
 						var places = searchBox.getPlaces();
 						if (places.length == 0) {
 							return;
 						}
 						markers.forEach(function(marker) {
 							marker.setMap(null);
 						});
 						markers = [];
 						var bounds = new google.maps.LatLngBounds();
 						places.forEach(function(place) {
 							if (!place.geometry) {
 								console.log("Returned place contains no geometry");
 								return;
 							}
 							var icon = {
 								url: place.icon,
 								size: new google.maps.Size(71, 71),
 								origin: new google.maps.Point(0, 0),
 								anchor: new google.maps.Point(17, 34),
 								scaledSize: new google.maps.Size(25, 25)
 							};
 							markers.push(new google.maps.Marker({
 								map: map,
 								icon: icon,
 								title: place.name,
 								position: place.geometry.location
 							}));
 							if (place.geometry.viewport) {
 								bounds.union(place.geometry.viewport);
 							} else {
 								bounds.extend(place.geometry.location);
 							}
 						});
 						map.fitBounds(bounds);
 					});
 				}
 			</script>
 			<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyBbki_Q1GMukzWPCMYh_k_aoar5u56_PNQ&libraries=places&callback=initAutocomplete" async defer></script>
 	</div>
 	</div>
 </body>

 </html>