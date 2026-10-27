<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: SPID - Servicios Publicos</title>
	<link href="css/css2.css?12_04_2021_07_53_14" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?12_04_2021_07_53_14" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?12_04_2021_07_53_14"></script>
	<script type="text/javascript" src="css/programas.js?12_04_2021_07_53_14"></script>
	<script>
		function procesos($tip) {
			switch ($tip) {
				case 1:
					if (document.form2.fecha.value != '' && document.form2.vigencias.value != "" && document.form2.periodo.value != "" && document.form2.periodo2.value != "") {
						if (document.form2.periodo2.value >= document.form2.periodo.value != "") {
							document.form2.oculto.value = '1';
							document.form2.submit();
						} else {
							despliegamodalm('visible', '2', 'Mes final no debe ser menor al mes inicial');
						}
					} else {
						despliegamodalm('visible', '2', 'Faltan datos para Calcular la Liquidacion de Facturacion');
					}
					break;
				case 2:
					despliegamodalm('visible', '4', 'Se generara las liquidaciones de este periodo, ¿Esta Seguro de Guardar?', '1');
					break;
			}
		}

		function callprogress(vValor) {
			document.getElementById("getprogress").innerHTML = vValor;
			document.getElementById("getProgressBarFill").innerHTML = '<div class="ProgressBarFill" style="width: ' + vValor + '%;"></div>';
			document.getElementById("botliquida").style.display = 'none';
			document.getElementById("titulog1").style.display = 'block';
			document.getElementById("progreso").style.display = 'block';
			document.getElementById("getProgressBarFill").style.display = 'block';
			if (vValor == 100) {
				document.getElementById("titulog2").style.display = 'block';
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

		function funcionmensaje() {}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 3;
					document.form2.submit();
					break;
			}
		}
	</script>
	<link rel="shortcut icon" href="favicon.ico" />
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("serv");
			</script>
			<td style='height:50px; width:36%;margin-right:0px;padding-right:0px'>
				<img src='imagenes/escudo.jpg' style='width:14%;height:131%;float:left;margin-top:1px;' />
				<table style='width:85%;height:100%; background: -webkit-linear-gradient(#80cf07,#187401);float:left; border-top-right-radius:4px; border-bottom-right-radius:4px;'>
					<tr>
						<td style='font-family:;font-style:italic;text-align:center;font-size:100%;color:#ffffff;'>MUNICIPIO DE CUBARRAL SP</td>
					</tr>
					<tr>
						<td style='font-family:;font-style:oblique;text-align:center;font-size:120%;color:#ffffff;'>VAMOS CON ENERGIA POR CUBARRAL</td>
					</tr>
				</table>
			</td>
			<td style="margin-left:0px;padding-left:0px ">
				<table class="inicio" style="width:100%;margin-left:0px;padding-left:0px">
					<tr>
						<td class="saludot" style="width:1.5cm;">Usuario: </td>
						<td>Sistema</td>
						<td class="saludot" style="width:1.5cm;">Perfil: </td>
						<td>Contador</td>
						<td rowspan="2"><img class="marco01" id="imagencmS" src="fotos/blanco.png" style="height:57px; width:50px;" /></td>
					</tr>
					<tr>
						<td class="saludot" style="width:1.5cm;">Fecha ingreso:</td>
						<td> 12-04-2021</td>
						<td class="saludot" style="width:1.5cm;">Hora Ingreso: </td>
						<td> 07:53:14</td>
					</tr>
				</table>
			</td>
		</tr>
		<tr>
			<td colspan="3">
				<ul class="mi-menu">
					<li><a onClick="location.href='principal.php'" style="cursor:pointer;">Inicio</a></li>
					<li><a style="cursor:pointer;">Archivos Maestros</a>
						<ul class="ws_css_cb_menum" style="width:530px;">
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-parametros.php">Parametros SP</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-buscapredios_basico.php">Actualizar Clientes</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-ingresos.php">Servicios</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-predios.php">Usuarios-Clientes</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-tarifas.php">Tarifas Servicios</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-subsidios.php">Subsidios</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-descuentos.php">Descuentos</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-contribuciones.php">Contribuciones</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-otroservicios.php">Otros Cobros</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-terceros.php">Terceros</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-estratos.php">Estratos</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-rutas.php">Rutas</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-barrios.php">Barrios</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-tasasinteres.php">Tasas de Interes</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-anomalias.php">Tipo de Lectura</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="">Frecuencia en SP</a></li>
							<li style="margin-left:-40px;
		border-left:#ccc 1px solid;
		padding-left:10px;
		padding-right:50px;"> <a href="serv-zonas.php">Zonas</a></li>
						</ul>
					</li>
					<li><a style="cursor:pointer;">Procesos</a>
						<ul class="ws_css_cb_menum" style="width:240px;">
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-menufacturacion.php">Menu facturación</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-novedadfactura.php">Novedades en Lecturas</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-lecturamedidores.php">Lectura Medidores</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="">Lectura por Lotes</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-novedades.php">Cobros Adicionales</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-recaudo.php">Recaudo Ventanilla</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-planos.php">Recaudo Banco</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="">Recaudo por Lotes</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-buscarabonos.php">Abonos</a></li>
						</ul>
					</li>
					<li><a style="cursor:pointer;">Herramientas</a>
						<ul class="ws_css_cb_menum" style="width:240px;">
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-facturarserviciosver.php">Ver Facturacion Grupal</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-medidores.php">Matricula Medidor</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-concecontables.php">Programación Contable</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="">Lectura de Muestras</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-cuentacobrosubs.php">Cuenta Cobro Subsidios</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-cierrecaja.php">Cierre Caja SP</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-facturaver.php">Ver Factura</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-importapredial.php">Validacion Predial IGAC</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-recaudo_reflejar.php">Reflejar Recaudo Ventanilla</a></li>
						</ul>
					</li>
					<li><a style="cursor:pointer;">Informes</a>
						<ul class="ws_css_cb_menum" style="width:240px;">
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-buscarfacturas.php">Imprimir Facturas</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-historicocliente.php">Reporte Historico Clientes</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-reporfactura.php">Reporte Facturacion</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-menureportes.php">Reportes</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-reportetercerosubs.php">Reporte Terceros Subsidios</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-reporclientes.php">Reporte Clientes</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-reporpredio.php">Estado de Cuenta</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-reporacueducto.php">Reporte Acueducto</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-reporalcantarillado.php">Reporte Alcantarillado</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-reporaseo.php">Reporte Aseo</a></li>
							<li style="margin-left:-30px;
		padding-left:0px;"> <a href="serv-reporecaudos.php">Reporte Recaudos</a></li>
						</ul>
					</li>
					<li><a onClick="mypop=window.open('../spid.php?pagina=ayuda.html','','');mypop.focus();" style="cursor:pointer;">Ayuda</a></li>
					<li style="text-align:right; float:right"><a>2021</a></li>
					<li style="vertical-align:bottom; line-height: 25px; float:right"><a>Ir a:<input name="atajos" type="search" size="11" placeholder="Digite atajo..." onkeypress="if(validateEnter(event) == true) {abriratajo(this.value)}"></a></li>
				</ul>
			</td>
		</tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="location.href='serv-liquidarservicios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='serv-buscaliquidarservicios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='serv-menuFacturacion01.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">

		<table class="inicio">
			<tr>
				<td class="titulos" colspan="13">Liquidacion Servicios</td>
				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1">No Liquidacion</td>
				<td><input name="idliqui" value="76" type="text" size="3" readonly></td>
				<td class="saludo1">Fecha Liquidacion</td>
				<td><input type="date" name="fecha" value="" onKeyUp="return tabular(event,this) "></td>
				<td class="saludo1">Vigencia</td>
				<td>
					<select name="vigencias" id="vigencias">
						<option value="">Sel..</option>
						<option value='2021'>2021</option>
						<option value='2020'>2020</option>
						<option value='2019'>2019</option>
					</select>
				</td>
				<td class="saludo1">Mes Inicial:</td>
				<td>
					<select name="periodo" id="periodo">
						<option value="-1">Seleccione ....</option>
						<option value='1'>ENERO</option>
						<option value='2'>FEBRERO</option>
						<option value='3'>MARZO</option>
						<option value='4'>ABRIL</option>
						<option value='5'>MAYO</option>
						<option value='6'>JUNIO</option>
						<option value='7'>JULIO</option>
						<option value='8'>AGOSTO</option>
						<option value='9'>SEPTIEMBRE</option>
						<option value='10'>OCTUBRE</option>
						<option value='11'>NOVIEMBRE</option>
						<option value='12'>DICIEMBRE</option>
					</select>
				</td>
				<td class="saludo1">Mes Final:</td>
				<td>
					<select name="periodo2" id="periodo2">
						<option value="-1">Seleccione ....</option>
						<option value='1'>ENERO</option>
						<option value='2'>FEBRERO</option>
						<option value='3'>MARZO</option>
						<option value='4'>ABRIL</option>
						<option value='5'>MAYO</option>
						<option value='6'>JUNIO</option>
						<option value='7'>JULIO</option>
						<option value='8'>AGOSTO</option>
						<option value='9'>SEPTIEMBRE</option>
						<option value='10'>OCTUBRE</option>
						<option value='11'>NOVIEMBRE</option>
						<option value='12'>DICIEMBRE</option>
					</select>
				</td>
				<td class="saludo1">Servicio:</td>
				<td>
					<select name="servicios" onKeyUp="return tabular(event,this)">
						<option value="">Todos ....</option>
						<option value='01'>01 - SERVICIO DE ACUEDUCTO</option>
						<option value='02'>02 - SERVICIO DE ALCANTARILLADO</option>
						<option value='03'>03 - SERVICIO DE ASEO</option>
					</select>
				</td>
				<td>
					<input type="button" name="buscapredios" value=" Consultar " onClick="procesos(1)" />
					<input type="hidden" name="oculto" id="oculto" value="0" />
					<input type="hidden" name="facturatot" id="facturatot" value="" />
					<input type="hidden" name="facturaini" id="facturaini" value="" />
					<input type="hidden" name="facturafin" id="facturafin" value="" />
					<input type="hidden" name="nomservicio" id="nomservicio" value="" />
					<input type="hidden" name="periodonom" id="periodonom" value="" />
					<input type="hidden" name="periodonom2" id="periodonom2" value="" />
					<input type="hidden" name="numres" id="numres" value="1000" />
					<input type="hidden" name="numpos" id="numpos" value="0" />
					<input type="hidden" name="nummul" id="nummul" value="0" />
					<input type="hidden" name="menuact" id="menuact" value="" />
				</td>
			</tr>
		</table>

		<div class='subpantallac5' style='height:30%;overflow-x:hidden;'>
			<table class='inicio'>
				<tr>
					<td class='titulos' colspan='8'>Facturaci&oacute;n sin Cerrar</td>
				</tr>
				<tr>
					<td class='titulos2' style='width:8%'>N&deg; Liquidaci&oacute;n</td>
					<td class='titulos2' style='width:8%'>Fecha</td>
					<td class='titulos2' style='width:6%'>Vigencia</td>
					<td class='titulos2' style='width:15%'>Periodos</td>
					<td class='titulos2' style='width:14%'>N&deg; Facturaci&oacute;n</td>
					<td class='titulos2' style='width:8%'>Total Facturas</td>
					<td class='titulos2'>Sevicios</td>
				</tr>
				<tr class='saludo2' onDblClick="mypop=window.open('serv-cortefact.php?idcorte=75','','');mypop.focus();" title='Doble Click para realizar el corte de la liquidaci&oacute;n N&deg; 75'>
					<td>75</td>
					<td>2021-03-15</td>
					<td>2021</td>
					<td>Febrero -Febrero</td>
					<td>117467 - 119358</td>
					<td>1892</td>
					<td>TODOS</td>
				</tr>
			</table>
		</div>
		<div class="subpantalla" style="height:40.5%; width:99.6%;">
		</div>
	</form>
</body>

</html>