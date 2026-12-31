<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function ponprefijo(pref,opc)
			{ 
				//alert(pref);
				opener.document.form2.cuenta.value =pref  ;
				opener.document.form2.ncuenta.value =opc ;
				opener.document.form2.cuenta.focus();
				//opener.document.form2.tercero.select();
				window.close() ;
			} 
		</script> 
	</head>
	<body>				
		<form action="" method="post" enctype="multipart/form-data" name="form1">
			<table class="inicio">
				<tr><td height="25" colspan="4" class="titulos" >Buscar CUENTAS </td></tr>
				<tr><td colspan="4" class="titulos2" >:&middot; Por Descripcion </td></tr>
				<tr>
					<td class="saludo1" >:&middot; Numero Cuenta:</td>
					<td  colspan="3"><input name="numero" type="text" size="30" >
					<input name="oculto" type="hidden" id="oculto" value="1" >
					<input type="submit" name="Submit" value="Buscar" >
					</td>
				</tr>
			</table>
			<div class="subpantalla" style="height:76.5%; width:99.6%; overflow-x:hidden;">
				<table class="inicio">
					<tr><td height="25" colspan="5" class="titulos" >Resultados Busqueda </td></tr>
					<tr>
						<td style='width:4%'  class="titulos2" >Item</td>
						<td style='width:12%'class="titulos2" >Cuenta </td>
						<td class="titulos2" >Descripcion</td>
						<td style='width:14%'class="titulos2" >Tipo</td>
						<td style='width:6%' class="titulos2" >Estado</td>
					</tr>
					<script>document.form1.numero.focus();</script>
					<?php
						//$oculto=$_POST['oculto'];
						//if($oculto!="")
						{
							$cond=" cuenta like'%".$_POST['numero']."%' or nombre like '%".strtoupper($_POST['numero'])."%'";
							$sqlr="Select distinct * from cuentasnicsp where".$cond." order by cuenta";
							$resp = mysqli_query($linkbd,$sqlr);			
							$co='saludo1a';
							$co2='saludo2';	
							$i=1;
							while ($r =$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null){
								echo "<tr class='$co' style='text-transform:uppercase' ";
								if ($r[5]=='Auxiliar'){
									echo "onClick=\"javascript:ponprefijo('$r[0]','$r[1]')\"";
								}
								echo">
								<td>$i</td>
								<td>$r[0]</td>
								<td>$r[1]</td>
								<td>$r[5]</td>
								<td style='text-align:center;'>$r[6]</td></tr>";
								$aux=$co;
								$co=$co2;
								$co2=$aux;
								$i=1+$i;
							}
							$_POST['oculto']="";
						}
					?>
				</table>
			</div>
		</form>
	</body>
</html>
