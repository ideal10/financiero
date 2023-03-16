<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
	<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="ie=edge"/>
		<meta name="viewport" content="user-scalable=no">
		<title>IDEAL 10 - Planeaci&oacute;n Estrat&eacute;gica</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<link href="sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script src="vue/vue.js"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"> </script>
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"> </script>
	</head>
	<body>
		<header>
			<table>
				<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>
		<section id="myapp" v-cloak >
			<nav>
				<table>
					<tr><?php menu_desplegable("teso");?></tr>
					<tr>
						<td colspan="3" class="cinta">
							<img src="imagenes/add.png" onClick="location.href='teso-notasbancarias_new.php'" class="mgbt" title="Nuevo"/>
							<img src="imagenes/guardad.png" title="Guardar" class="mgbt1"/>
							<img src="imagenes/busca.png" onClick="location.href='teso-buscanotasbancarias_new.php'" class="mgbt" title="Buscar"/>
							<img src="imagenes/agenda1.png" title="Agenda" onClick="mypop=window.open('teso-principal.php','','');mypop.focus()" class="mgbt"/>
							<img src="imagenes/nv.png" onClick="mypop=window.open('teso-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
						</td>
					</tr>
				</table>
			</nav>
			<article>
				<table class='tablamv'>
					<tbody style="overflow:hidden !important;">
						<tr >
							<td class="titulos"  colspan="2" >Buscar Notas Bancarias</td>
							<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="tamano01" style="width:3cm;">:&middot; Fecha Inicial:</td>
							<td style="width:15%;"><input type="text" name="fecha"  value="<?php echo $_POST['fecha']?>" onKeyUp="return tabular(event,this)" id="fc_1198971545" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off" onChange="" style="width:100%; height: 30px !important;" readonly></td>
							<td class="tamano01" style="width:3cm;" >:&middot; Fecha Final:</td>
							<td style="width:15%;"><input type="text" name="fecha2" value="<?php echo $_POST['fecha2']?>" onKeyUp="return tabular(event,this)" id="fc_1198971546" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" autocomplete="off" onChange="" style="width:100%; height: 30px !important;" readonly></td>
							<td style="padding-bottom:0px"><em class="botonflechaverde" v-on:Click="validarBusqueda();">Buscar</em></td>
							<td></td>
						</tr>
					</tbody>
					<thead>
						<tr>
							<th class='titulos' style="width:10%; font: 120% sans-serif; border-radius: 5px 0 0 0;">No Nota Bancaria</th>
							<th class='titulos' style="width:10%; font: 120% sans-serif;">Fecha Costo</th>
							<th class='titulos' style="width:47%; font: 120% sans-serif;">Concepto Nota Bancaria</th>
							<th class='titulos' style="width:15%; font: 120% sans-serif;">Valor</th>
							<th class='titulos' style="width:10%; font: 110% sans-serif; ">Anular</th>
							<th class='titulos' style="font: 120% sans-serif; border-radius: 0 5px 0 0;">Estado Banco</th>

						</tr>
					</thead>
					<tbody>
						<tr v-for="(vcNotas,index) in selectNotas" v-on:click="cargaInfoNotas( vcCuentas[5])" v-bind:class="index % 2 ? 'saludo1a' : 'saludo2'" style="text-rendering: optimizeLegibility; cursor: pointer !important;" >
							<td style="width:10%; font: 110% sans-serif; padding-left:10px; text-align:center;">{{ vcNotas[0] }}</td>
							<td style="width:10%; font: 110% sans-serif; padding-left:10px; text-align:center;">{{ vcNotas[1] }}</td>
							<td style="width:47%;font: 110% sans-serif; padding-left:10px">{{ vcNotas[2] }}</td>
							<td style="width:15%; font: 110% sans-serif; padding-left:10px; text-align:right;">{{ formatonumero(vcNotas[3]) }}</td>
							<td style="width:13%; font: 110% sans-serif; padding-left:10px; text-align:center;"><img v-bind:src="vcNotas[4] == 'S' ? 'imagenes/borrar01.png' : 'imagenes/borrar02.png'" v-bind:class="vcNotas[4] == 'S' ? 'mgbt' : 'mgbt1'" /></td>
							<td style="font: 110% sans-serif; padding-left:10px; text-align:center;"><div v-bind:class="vcNotas[4] == 'S' ? 'luz_verde' : 'luz_roja'" style="background: linear-gradient(to bottom, transparent, green);" v-bind:title="vcNotas[4] == 'S' ? 'Nota Activa' : 'Nota Anulada'"></div></td>
						</tr>
					</tbody>
				</table>
				
			</article>
			<div id="cargando" v-if="loading" class="loading">
					<span>Cargando...</span>
			</div>
		</section>
		<script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script src="vue/tesoreria/teso-buscanotasbancarias_new.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
	</body>
</html>