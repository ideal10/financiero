<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	require "validaciones.inc";

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE > 
<html lang="es">
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
		<link href="favicon.ico" rel="shortcut icon"/>
        <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
        <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
        <script src="css/calendario.js"></script>
		<script> 
			function ponprefijo(pref,opc,tipoDoc,nombrerazonsocial){ 
			//alert(pref);
				var tipodocumento='';
				if (nombrerazonsocial=='') {
					tipodocumento='C';
				}else{
					tipodocumento='N';
				}
				/*if (tipoDoc==31) {
					tipodocumento='N';
				}else if (tipoDoc==11) {
					tipodocumento='R';
				}else if (tipoDoc==13) {
					tipodocumento='C';
				}else if (tipoDoc==22) {
					tipodocumento='E';
				}else if (tipoDoc==41) {
					tipodocumento='P';
				}*/

				 opener.document.form2.tercero.value =pref ;
				 opener.document.form2.ntercero.value =opc ;
				 opener.document.form2.tipoDoc.value =tipodocumento ;
				 opener.document.form2.tercero.focus();
				// //parent.document.form2.tercero.value =pref ;
				//opener.document.form2.cc.select();
				window.close() ;
				/*parent.document.form2.tercero.value =pref ;
				parent.document.form2.ntercero.value =opc ;
				parent.despliegamodal2("hidden");*/
			} 
        </script>
</head>
<body >
  <form action="" method="post" enctype="multipart/form-data" name="form1">
<table  class="inicio" align="center" >
	<tr><td class="titulos" colspan="4">:: Buscar Tercero</td></tr>
	<tr>
      	<td class="saludo1">Nombre o apellidos:</td>
        <td><input name="nombre" type="text" value="" size="40"></td>
    </tr>
   	<tr>
        <td class="saludo1">Documento: </td>
        <td><input name="documento" type="text" id="documento" value="">&nbsp;&nbsp;
		<input type="submit" name="Submit" value="Buscar" >
	</tr>                       
</table> 
    	<input name="oculto" type="hidden" value="1"></td>
    <div class="subpantalla" style="height:80.5%; width:99.6%; overflow-x:hidden;">
    	<script>
		  		document.form1.nombre.focus();	
			</script>
      <?php
$oculto=$_POST['oculto'];
//if($_POST[oculto])
{
			$crit1=" ";
			$crit2=" ";
			if ($_POST['nombre']!="")
			$crit1=" and (terceros.nombre1 like '%".$_POST['nombre']."%' or terceros.nombre2 like '%".$_POST['nombre']."%' or terceros.apellido1 like '%".$_POST['nombre']."%' or terceros.apellido2 like '%".$_POST['nombre']."%' or terceros.razonsocial like '%".$_POST['nombre']."%') ";
			if ($_POST['documento']!="")
			$crit2=" and terceros.cedulanit like '%$_POST[documento]%' ";
			//sacar el consecutivo 
			$sqlr="select *from terceros where terceros.estado='S' ".$crit1.$crit2." order by terceros.apellido1,terceros.apellido2,terceros.nombre1,terceros.nombre2";
			 // echo "<div><div>sqlr:".$sqlr."</div></div>";
			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
			$con=1;
			echo "<table class='inicio' align='center' width='99%'><tr><td colspan='8' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='8'>Terceros Encontrados: $ntr</td></tr><tr><td class='titulos2' width='2%'>Item</td><td class='titulos2' width='30%'>RAZON SOCIAL</td><td class='titulos2' width='10%'>PRIMER APELLIDO</td><td class='titulos2' width='10%'>SEGUNDO APELLIDO</td><td class='titulos2' width='10%'>PRIMER NOMBRE</td><td class='titulos2' width='10%'>SEGUNDO NOMBRE</td><td class='titulos2' width='4%'>DOCUMENTO</td></tr>";	
			//echo "nr:".$nr;
			$iter='saludo1a';
			$iter2='saludo2';
			 while ($row =$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) 
			 {
			   if ($row[11]=='31')
			   {
					if($row[5]!=''){
						$ntercero=$row[5];
					}else{
						$ntercero=$row[3].' '.$row[4].' '.$row[1].' '.$row[2];
					}
			   }
			   else {
				  $ntercero=$row[3].' '.$row[4].' '.$row[1].' '.$row[2];
			   }
				 echo"<tr class='$iter' onClick=\"javascript:ponprefijo('$row[12]','$ntercero','$row[11]','$row[5]')\" onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" >
				 		<td>$con</td>
				 		<td>".strtoupper($row[5])."</td>
				 		<td>".strtoupper($row[3])."</td>
				 		<td>".strtoupper($row[4])."</td>
				 		<td >".strtoupper($row[1])."</td>
				 		<td>".strtoupper($row[2])."</td>
				 		<td>$row[12]</td>
				 		</tr>";
				 $con+=1;
				 $aux=$iter;
				 $iter=$iter2;
				 $iter2=$aux;
			 }
			 echo"</table>";
}
?>
</div>
</form>
</body>
</html>
