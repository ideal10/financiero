<?php //V 1000 12/12/16 ?> 
<?php
require "comun.inc";
require"funciones.inc";
//require "encrip.inc";
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
  	<head>
		<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: SPID - Servicios Publicos</title>
		<script src="css/calendario.js">
		</script>
		<script language="javascript">
		var anterior;
		</script>
		<script> 
		function ponprefijo(pref,opc){ 
			opener.document.form2.medidor.value =pref  ;
			opener.document.form2.medidor.focus();		
			window.close() ;
		} 
		</script> 
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<?php titlepag();?>
	</head>
<body >
	<form action="" method="post" enctype="multipart/form-data" name="form1">
		<table class="inicio">
			<tr >
				<td height="25" colspan="4" class="titulos" >Buscar Medidores </td>
				<td class="cerrar">
					<a onClick="parent.despliegamodal2('hidden');" href="#" >&nbsp;Cerrar</a>
					</td>
			</tr>
			<tr >
				<td class="saludo1" >:&middot; Serial o Descripcion:</td>
				<td  colspan="3"><input name="numero" type="text" size="30" >
					<input name="oculto" type="hidden" id="oculto" value="1" >
					<input type="submit" name="Submit" value="Buscar" >
				</td>
			</tr>
		</table>
	</form>
    <table class="inicio">
		<tr >
			<td height="25" colspan="7" class="titulos" >Resultados Busqueda </td>
		</tr>
		<tr >
			<td class="titulos2" >Item</td>
			<td class="titulos2" >C&oacute;digo </td>
			<td class="titulos2" >Descripci&oacute;n</td>
			<td class="titulos2" >Serial</td>
			<td class="titulos2" >Referencia</td>
			<td class="titulos2" >Diametro</td>
			<td class="titulos2" >Fecha Activaci&oacute;n</td>
		</tr>
		<?php
			$link=conectar_bd();
			if($_POST[numero]!=""){
				$cond="and serial like'%".$_POST[numero]."%' or descripcion like '%".strtoupper($_POST[numero])."%'";
			}
			$sqlr="Select * from srvmedidores where estado='S' ".$cond." order by id";
			$resp = mysql_query($sqlr,$link);			
			$co='saludo1';
			$co2='saludo2';	
			$i=1;
			while ($r =mysql_fetch_row($resp)) 
			{
			echo 	'<tr class="'.$co.'" ondblclick="parent.respuestaModalBusqueda2(\''.$_GET['table'].'\', \''.$r[0].'\', \'\', \''.$r[4].'\', \''.$r[5].'\');">
						<td>'.$i.'</td>
						<td>'.$r[0].'</td>
						<td>'.ucwords(strtolower($r[1])).'</td>
						<td>'.$r[4].'</td>
						<td>'.$r[5].'</td>
						<td>'.$r[6].'</td>
						<td>'.$r[7].'</td>
					</tr>';
			$aux=$co;
			$co=$co2;
			$co2=$aux;
			$i=1+$i;
			}
		?>
</table>
</div>
</body>
</html>
