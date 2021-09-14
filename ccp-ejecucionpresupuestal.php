<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	sesion();
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Spid - Presupuesto</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js?<?php echo date('d_m_Y_h_i_s');?>'></script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("ccpet");?></tr>
			<tr>
				<td colspan="3" class="cinta"><img src="imagenes/add2.png" class="mgbt1"><img src="imagenes/guardad.png" style="width:24px;" class="mgbt1"><img src="imagenes/buscad.png" class="mgbt1"><img src="imagenes/nv.png" title="Nueva Ventana" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="mgbt"></td>
			</tr>
		</table>
		<form name="form2" method="post" action="">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="2">.: Ejecuci&oacute;n Presupuestal </td>
					<td class="cerrar" style="width:7%;" ><a href="ccp-principal.php">&nbsp;Cerrar</a></td>
				</tr>
					<td style="background-repeat:no-repeat; background-position:center;">
						<ol id="lista2">
							<li onClick="location.href='ccp-ejecucionpresupuestalcuipo.php'" style="cursor:pointer;">Ejecuci&oacute;n presupuestal CCPET - Gastos</li>
							<li onClick="location.href='ccp-ejecucionpresupuestalcuipo_porcuenta.php'" style="cursor:pointer;">Ejecuci&oacute;n presupuestal CCPET - Auxiliar por Cuentas Gastos</li>
							<li onClick="location.href='ccp-ejecucioningresos.php'" style="cursor:pointer;">Ejecuci&oacute;n presupuesto ingresos</li>
							<li onClick="location.href='ccp-ejecuciongastos.php'" style="cursor:pointer;">Ejecuci&oacute;n presupuesto gastos a nivel cuentas</li>
							<li onClick="location.href='ccp-auxiliarcuentaingresos.php'" style="cursor:pointer;">Ejecuci&oacute;n por cuentas de ingresos</li>
							<li onClick="location.href='ccp-auxiliarcuentagastos.php'" style="cursor:pointer;">Ejecuci&oacute;n por cuentas de gastos vertical</li>
							<li onClick="location.href='ccp-informecomprobantes.php'" style="cursor:pointer;">Ejecuci&oacute;n por cuentas de gastos horizontal</li>
							<li onClick="location.href='ccp-auxiliarcuentacomprobante.php'" style="cursor:pointer;">Ejecuci&oacute;n por tipo de comprobante</li>
							<li onClick="location.href='ccp-estadoregistro.php'" style="cursor:pointer;">Estado de registros</li>
							<li onClick="location.href='ccp-reportesaldopresupuestal.php'" style="cursor:pointer;">Reportes saldo presupuestal</li>  
						</ol>
				</td>
				</tr>
			</table>
		</form>
	</body>
	<script>
	jQuery(function($)
	{
		var user ="<?php echo $_SESSION[cedulausu]; ?>";
		var bloque='';
		$.post('peticionesjquery/seleccionavigencia.php',{usuario: user},selectresponse);
		$('#cambioVigencia').change(function(event)
		{
			var valor= $('#cambioVigencia').val();
			var user ="<?php echo $_SESSION[cedulausu]; ?>";
			var confirma=confirm('�Realmente desea cambiar la vigencia?');
			if(confirma)
			{
				var anobloqueo=bloqueo.split("-");
				var ano=anobloqueo[0];
				if(valor < ano)
				{
					if(confirm("Tenga en cuenta va a entrar a un periodo bloqueado. Desea continuar"))
					{$.post('peticionesjquery/cambiovigencia.php',{valor: valor,usuario: user},updateresponse);}
					else {location.reload();}
				}
				else {$.post('peticionesjquery/cambiovigencia.php',{valor: valor,usuario: user},updateresponse);}
			}
			else {location.reload();}
		});
		function updateresponse(data)
		{
			json=eval(data);
			if(json[0].respuesta=='2'){alert("Vigencia modificada con exito");}
			else if(json[0].respuesta=='3'){alert("Error al modificar la vigencia");}
			location.reload();
		}
		function selectresponse(data)
		{ 
			json=eval(data);
			$('#cambioVigencia').val(json[0].vigencia);
			bloqueo=json[0].bloqueo;
		}
	}); 

	</script>
</html>