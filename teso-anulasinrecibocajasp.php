<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	require "validaciones.inc";

	$linkbd_V7 = conectar_v7();
	$linkbd_V7 -> set_charset("utf8");

	session_start();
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
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js"></script>
        <script type="text/javascript" src="css/calendario.js"></script>
		<script>
			//************* ver reporte ************
			//***************************************
			function verep(idfac)
			{
				document.form1.oculto.value=idfac;
				document.form1.submit();
			}
			//************* genera reporte ************
			//***************************************
			function genrep(idfac)
			{
				document.form2.oculto.value=idfac;
				document.form2.submit();
			}
			function buscacta(e)
			{
				if (document.form2.cuenta.value!="")
				{
					document.form2.bc.value='1';
					document.form2.submit();
				}
			}
			function validar()
			{
				document.form2.submit();
			}
			function buscater(e)
			{
				if (document.form2.tercero.value!="")
				{
					document.form2.bt.value='1';
					document.form2.submit();
				}
			}
			function agregardetalle()
			{
				if(document.form2.numero.value!="" &&  document.form2.valor.value>0 &&  document.form2.banco.value!=""  )
				{ 
					document.form2.agregadet.value=1;
					//			document.form2.chacuerdo.value=2;
					document.form2.submit();
				}
				else
				{
					alert("Falta informacion para poder Agregar");
				}
			}
			//************* genera reporte ************
			//***************************************
			function eliminar(idr)
			{
				if (confirm("Esta Seguro de Eliminar el Recibo de Caja No "+idr))
				{
					document.form2.oculto.value=2;
					document.form2.var1.value=idr;
					document.form2.submit();
				}
			}
			//************* genera reporte ************
			//***************************************
			function guardar()
			{
				if (document.form2.fecha.value!='')
				{
					if (confirm("Esta Seguro de Guardar"))
					{
						document.form2.oculto.value=2;
						document.form2.submit();
					}
				}
				else
				{
					alert('Faltan datos para completar el registro');
					document.form2.fecha.focus();
					document.form2.fecha.select();
				}
			}
			function pdf()
			{
				document.form2.action="teso-pdfconsignaciones.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
				document.form2.action="";
				document.form2.target="";
			}
		</script>
    </head>
    <body>
        <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>
        <table>
            <tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
            <tr><?php menu_desplegable("teso");?></tr>
        	<tr>
          		<td colspan="3" class="cinta">
					<a href="teso-sinrecibocajasp.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a> 
                	<a class="mgbt"><img src="imagenes/guardad.png"/></a>
					<a class="mgbt"><img src="imagenes/buscad.png"/></a>
					<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda"/></a>
					<a onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
				</td>
          	</tr>	
        </table>
 		<form name="form2" method="post" action="teso-anulasinrecibocajasp.php">
			<table  class="inicio" align="center" >
				<tr>
					<td class="titulos" colspan="6">:. Anular Ingresos Servicios Publicos</td>
					<td width="70" class="cerrar" ><a href="teso-principal.php">Cerrar</a></td>
				</tr>
      			<tr>
					<td width="168" class="saludo1">Numero Ingreso:</td>
					<td width="154" ><input name="numero" type="text" value="" >
        			</td>
         			<td width="144" class="saludo1">Concepto Ingreso: </td>
    				<td width="498" ><input name="nombre" type="text" value="" size="80" ></td>
  
	   
          			<input name="oculto" type="hidden" value="1">
					<input name="var1" type="hidden" value=<?php echo $_POST['var1'];?>>
        		</tr>                       
    		</table>    
    		<div class="subpantallap" style="height:68.5%; width:99.6%;">
   				<?php
				   
				$oculto=$_POST['oculto'];
				if($_POST['oculto']==2)
				{
					$sqlr="select * from tesosinreciboscajasp where id_recibos=$_POST[var1]";
					$resp = mysqli_query($linkbd, $sqlr);
					$row = mysqli_fetch_row($resp);
					//********Comprobante contable en 000000000000
					$sqlr="update comprobante_cab set total_debito=0,total_credito=0,estado='0' where tipo_comp='37' and numerotipo=$row[0]";
					mysqli_query($linkbd, $sqlr);
					//echo $sqlr;
					$sqlr="update comprobante_det set valdebito=0,valcredito=0 where id_comp='37 $row[0]'";
					mysqli_query($linkbd, $sqlr);
	 
					if($row[10]=='3')
					{
						$sqlr="update tesosinrecaudossp set estado='S' where id_recaudo=$row[4]";
						mysqli_query($linkbd, $sqlr);
	   				} 
					//******** RECIBO DE CAJA ANULAR 'N'	 
					$sqlr="update tesosinreciboscajasp set estado='N' where id_recibos=$row[0]";
					mysqli_query($linkbd, $sqlr);
					$sqlr="update pptocomprobante_cab set estado='0' where  tipo_comp='23' and numerotipo=$row[0]";
					mysqli_query($linkbd, $sqlr);
				}
				
				$oculto=$_POST['oculto'];
				
					$crit1=" ";
					$crit2=" ";
					if ($_POST['numero']!="")
					$crit1=" and tesosinreciboscajasp.id_recibos like '%".$_POST['numero']."%' ";
					if ($_POST['nombre']!="")
					{//$crit2=" and tesorecaudos.concepto like '%".$_POST[nombre]."%'  ";}
					}
					$sqlr="select *from tesosinreciboscajasp where tesosinreciboscajasp.estado<>'' ".$crit1.$crit2." order by tesosinreciboscajasp.id_recibos DESC";
					// echo "<div><div>sqlr:".$sqlr."</div></div>";
					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = mysqli_num_rows($resp);
					$con=1;

					echo "<table class='inicio' align='center' ><tr><td colspan='10' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='2'>Recibos de Caja Encontrados: $ntr</td></tr><tr><td width='150' class='titulos2'>No Recibo</td><td class='titulos2'>Concepto</td><td class='titulos2'>Fecha</td><td class='titulos2'>Contribuyente</td><td class='titulos2'>Valor</td><td class='titulos2'>No Liquid.</td><td class='titulos2'>Tipo</td><td class='titulos2'>ESTADO</td><td class='titulos2' width='5%'><center>Anular</td><td class='titulos2' width='5%'><center>Editar</td></tr>";	
					//echo "nr:".$nr;
					$iter='saludo1a';
					$iter2='saludo2';
					$tipos=array('Predial','Industria y Comercio','Otros Recaudos');
					while ($row = mysqli_fetch_row($resp)) 
					{
						$ntercero=buscatercero($row[15]);
						if ($row[9]=="S"){$imgsem="src='imagenes/sema_verdeON.jpg' title='Activo'";}
						else{$imgsem="src='imagenes/sema_rojoON.jpg' title='Inactivo'";}
						echo "<tr class='$iter'><td>$row[0]</td><td>$row[17]</td><td>$row[2]</td><td>$ntercero</td><td>".number_format($row[8],2)."</td><td>$row[4]</td><td>".$tipos[$row[10]-1]."</td><td style='text-align:center;'><img $imgsem style='width:18px'></td>";
						if ($row[9]=='S')
						echo "<td style='text-align:center;'><a href='#' onClick=eliminar($row[0])><img src='imagenes/anular.png'></a></td>";
						if ($row[9]=='N')
						echo "<td></td>";
						echo "<td style='text-align:center;'><a href='teso-sinrecibocajaspver.php?idrecibo=$row[0]&tiporeca=$row[10]'><img src='imagenes/b_edit.png' style='width:18px' title='Editar'></a></td></tr>";
						$con+=1;
						$aux=$iter;
						$iter=$iter2;
						$iter2=$aux;	
 					}
 					echo"</table>";
				
				?>
			</div>
		</form> 
	</body>
</html>