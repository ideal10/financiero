<?php //V 1000 12/12/16 ?> 
<!--V 1.0 24/02/2015-->
<?php
	require"comun.inc";
	require"funciones.inc";
	sesion();
	$linkbd=conectar_bd();	
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	header("Cache-control: private"); // Arregla IE 6
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Spid - Gestion Humana</title>
        <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <script src="css/calendario.js"></script>
		<script type="text/javascript" src="css/programas.js"></script>
<script>
//************* ver reporte ************
function verep(idfac){document.form1.oculto.value=idfac;document.form1.submit();}
//************* genera reporte ************
function genrep(idfac){document.form2.oculto.value=idfac;document.form2.submit();}
//************* genera reporte ************
function guardar()
{
	if (document.form2.tperiodo.value!='' && document.form2.periodo.value!='')
  		{if (confirm("Esta Seguro de Guardar")){document.form2.oculto.value=2;document.form2.submit();}}
  	else{alert('Faltan datos para completar el registro');}
}
function validar(formulario)
{
	//document.form2.cperiodo.value='1';	
	//document.form2.oculto.value = '1';
	
	if(document.form2.idcomp.value=="")
		{document.form2.oculto2.value = '1';
			document.form2.action="hum-reportenom.php";
			document.form2.submit();}
	if(document.form2.idcomp.value!="")
		{document.form2.oculto.value = '1';
			document.form2.action="hum-reportenom.php";
			document.form2.submit();}
}
function cleanForm()
{
	document.form2.nombre1.value="";
	document.form2.nombre2.value="";
	document.form2.apellido1.value="";
	document.form2.apellido2.value="";
	document.form2.documento.value="";
	document.form2.codver.value="";
	document.form2.telefono.value="";
	document.form2.direccion.value="";
	document.form2.email.value="";
	document.form2.web.value="";
	document.form2.celular.value="";
	document.form2.razonsocial.value="";
}
function marcar(indice,posicion)
{
	vvigencias=document.getElementsByName('empleados[]');
	vtabla=document.getElementById('fila'+indice);
	clase=vtabla.className;
	//alert(' este '+indice+' ch '+posicion);
	if(vvigencias.item(posicion).checked)
	{
		//alert(' este '+indice+' ch '+indice);
		vtabla.style.backgroundColor='#3399bb'; 
	}
	else
	{
		e=vvigencias.item(posicion).value;
		//alert(' este '+indice+' sch '+indice);
		document.getElementById('fila'+e).style.backgroundColor='#ffffff';
	}
	sumarconc();
 }
function excell()
{
	document.form2.action="hum-reportenominaexcel2.php";
	document.form2.target="_BLANK";
	document.form2.submit(); 
	document.form2.action="";
	document.form2.target="";
}
function pdf()
{
	document.form2.action="pdfreportennom.php";
	document.form2.target="_BLANK";
	document.form2.submit(); 
	document.form2.action="";
	document.form2.target="";
}
</script>
<?php titlepag();?>
</head>
<body>
<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
<span id="todastablas2"></span>
<table>
   	<tr>
    	<script>barra_imagenes("hum");</script>
        <?php cuadro_titulos();?>
    </tr>
    <tr>
        <?php menu_desplegable("hum");?>
    </tr>
	<tr>
  		<td colspan="3" class="cinta"><a href="hum-reportenom.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo" /></a><a href="#" class="mgbt"><img src="imagenes/guardad.png" title="Guardar"/></a><a href="#" onClick='validar()' class="mgbt"><img src="imagenes/busca.png" title="Buscar" /></a><a href="#" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva Ventana"></a><a href="#" onClick="pdf()" class="mgbt"><img src="imagenes/print.png" title="Imprimir"></a><a href="#" onClick='excell()' class="mgbt"><img src="imagenes/excel.png"  title="Excel"></a></td></tr>	
</table>
<form name="form2" method="post" action="">
<table  class="inicio" align="center" >
    <tr>
       <td class="titulos" colspan="8">:: Buscar Nomina</td>
       <td style='width:6%' class="cerrar" ><a href="hum-principal.php">Cerrar</a></td>
    </tr>
    <tr>
        <td class="saludo1" style='width:7%'>No Liquidacion:</td>
        <td style='width:1%'><input name="idcomp" type="text" value="<?php echo $_POST[idcomp]?>" onBlur="validar()"></td>
        <td class="saludo1" style='width:1%'>Vigencia:</td> 
        <td><input name="vigencia" type="text"  value="<?php echo $_POST[vigencia]?>" readonly></td>
        <input name="oculto" type="hidden" value="0">
        <input name="oculto2" type="hidden" value="0">
    </tr>
</table>
	<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden">   	
	<?php
			$oculto = $_POST[oculto];
			if($_POST[oculto] == '1')
			{
						$crit1=" ";
						$crit2=" ";
						echo "
						<table class='inicio' align='center' width='99%'>
							<tr><td colspan='20' class='titulos'>.: Resultados Busqueda: $ntr Empleados</td></tr>
							<tr>
								<td class='titulos2'>Id</td>
								<td class='titulos2' >SECTOR</td>
								<td class='titulos2' width='1%'>Vac<input type='checkbox' name='todos' value=''  onClick='' $chk></td>
								<td class='titulos2' >EMPLEADO</td>
								<td class='titulos2' width='2%'>Doc Id</td>
								<td class='titulos2' >SAL BAS</td>
								<td class='titulos2' >DIAS LIQ</td>
								<td class='titulos2' >Dias Novedad</td>
								<td class='titulos2' >DEVENGADO</td>
								<td class='titulos2' >AUX ALIM</td>
								<td class='titulos2' >AUX TRAN</td>
								<td class='titulos2' >HORAS EXTRAS</td>
								<td class='titulos2' >TOT DEV</td>
								<td class='titulos2' >SALUD</td>
								<td class='titulos2' >PENSION</td>
								<td class='titulos2' >F SOLIDA</td>
								<td class='titulos2' >RETE FTE</td>
								<td class='titulos2' >OTRAS DEDUC</td>
								<td class='titulos2' >TOT DEDUC</td>
								<td class='titulos2' >NETO PAG</td>
							</tr>";	
						$iter='zebra1';
						$iter2='zebra2';
						$con=1;
						$_POST[totaldevini]=$_POST[totalauxalim]=$_POST[totalauxtra]=$_POST[totalhorex]=$_POST[totaldevtot]=$_POST[totalsalud]=$_POST[totalpension]=$_POST[totalfondosolida]=$_POST[totalotrasreducciones]=$_POST[totaldeductot]=$_POST[totalnetopago]=0;
							$sqlr="SELECT * FROM humnomina WHERE id_nom = ".$_POST[idcomp]."";
							$resp = mysql_query($sqlr,$linkbd);
	 						while ($row1 =mysql_fetch_row($resp))
	 						{
	 							echo "<script> document.form2.vigencia.value = $row1[7]; </script>";
	 							
	 						}
							$sqlrt="SELECT id_nom,cedulanit,salbas,diaslab,SUM(devendias),SUM(ibc),SUM(auxalim),SUM(auxtran),SUM(valhorex), SUM(totaldev),SUM(salud),SUM(saludemp),SUM(pension),SUM(pensionemp),SUM(fondosolid),SUM(retefte),SUM(otrasdeduc),SUM(totaldeduc),SUM(netopagar), idfuncionario FROM humnomina_det WHERE id_nom = '$_POST[idcomp]' GROUP BY idfuncionario ";
							$respt = mysql_query($sqlrt,$linkbd);
	 						while ($rowt =mysql_fetch_row($respt)) 
							{
								$empleado=buscatercero($rowt[1]);
								$diasla=$diasnov=$pagosubali=$devenfun=0;								
								$sqldl="SELECT diaslab,detalle FROM humnomina_det WHERE id_nom = '$_POST[idcomp]' AND idfuncionario='$rowt[19]' AND tipopago='01'";
								$resdl = mysql_query($sqldl,$linkbd);
								while ($rowdl =mysql_fetch_row($resdl))
								{
									if($rowdl[1]=='nomina'){$diasla=$diasla+$rowdl[0];}
									else{$diasnov=$diasnov+$rowdl[0];}
								}
								$sqlsub="SELECT totaldev FROM humnomina_det WHERE id_nom = '$_POST[idcomp]' AND idfuncionario='$rowt[19]' AND tipopago='07'";
								$ressub = mysql_query($sqlsub,$linkbd);
								$rowsub =mysql_fetch_row($ressub);
								if($rowsub[0]!='')
								{
									$pagosubali=$rowsub[0];
									$devenfun=$rowt[4]-$rowsub[0];
								}
								else
								{
									$pagosubali=$rowt[6];
									$devenfun=$rowt[4];
								}
								
								
								$sqlrn="select fondopensionestipo from terceros_nomina where cedulanit='$rowt[1]' ";
								$rown =mysql_fetch_row(mysql_query($sqlrn,$linkbd));
								$tipofondopension=$rown[0];
								echo "
								<tr  class='$iter' style='text-transform:uppercase'>
									<td style='font-size:10px;'>$con</td>
									<td style='font-size:10px;'>$tipofondopension</td>
									<td style='font-size:10px;'><input type='checkbox' name='empleados[]' value='$row[12]'  onClick='marcar($row[12],$con);' $chk></td>
									<td style='font-size:10px;'>$empleado</td>
									<td style='font-size:10px;'>$rowt[1]</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[2],0)." </td>
									<td style='font-size:10px;'>$diasla</td>
									<td style='font-size:10px;'>$diasnov</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($devenfun,0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($pagosubali,0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[7],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[8],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[9],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[10],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[12],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[14],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[15],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[16],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[17],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[18],0)."</td>
									<input type='hidden' name='cont[]' value='".$con."'>
									<input type='hidden' name='empleados[]' value='".$empleado."'>
									<input type='hidden' name='dias[]' value='$diasla'>
									<input type='hidden' name='basico[]' value='".$rowt[2]."'>
									<input type='hidden' name='deveng[]' value='$devenfun'>
									<input type='hidden' name='auxali[]' value='$pagosubali'>
									<input type='hidden' name='auxtrans[]' value='".$rowt[7]."'>
									<input type='hidden' name='horas_ex[]' value='".$rowt[8]."'>
									<input type='hidden' name='totaldev[]' value='".$rowt[9]."'>
									<input type='hidden' name='ibc[]' value='".$rowt[5]."'>
									<input type='hidden' name='salud[]' value='".$rowt[10]."'>
									<input type='hidden' name='pension[]' value='".$rowt[12]."'>
									<input type='hidden' name='fsoli[]' value='".$rowt[14]."'>
									<input type='hidden' name='retefuen[]' value='".$rowt[15]."'>
									<input type='hidden' name='otrasded[]' value='".$rowt[16]."'>
									<input type='hidden' name='totalded[]' value='".$rowt[17]."'>
									<input type='hidden' name='netopag[]' value='$rowt[18]'>
								</tr>
								";
								$con+=1;
								$aux=$iter;
								$iter=$iter2;
								$iter2=$aux;
								$_POST[totaldevini]=$_POST[totaldevini]+$devenfun;
								$_POST[totalauxalim]=$_POST[totalauxalim]+$pagosubali;
								$_POST[totalauxtra]=$_POST[totalauxtra]+$rowt[7];
								$_POST[totalhorex]=$_POST[totalhorex]+$rowt[8];
								$_POST[totaldevtot]=$_POST[totaldevtot]+$rowt[9];
								$_POST[totalibc]=$_POST[totalibc]+$rowt[5];
								$_POST[totalsalud]=$_POST[totalsalud]+$rowt[10];
								$_POST[totalpension]=$_POST[totalpension]+$rowt[12];
								$_POST[totalfondosolida]=$_POST[totalfondosolida]+$rowt[14];
								$_POST[totalretef]=$_POST[totalretef]+$rowt[15];
								$_POST[totalotrasreducciones]=$_POST[totalotrasreducciones]+$rowt[16];
								$_POST[totaldeductot]=$_POST[totaldeductot]+$rowt[17];
								$_POST[totalnetopago]=$_POST[totalnetopago]+$rowt[18];
							}
						echo "
						<tr class='saludo3'>
							<td colspan='8'></td>
							<td style='text-align:right;'>$".number_format($_POST[totaldevini],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalauxalim],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalauxtra],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalhorex],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totaldevtot],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalsalud],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalpension],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalfondosolida],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalretef],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalotrasreducciones],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totaldeductot],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalnetopago],0)."</td>
							<input name='totaldevini' type='hidden' value='$_POST[totaldevini]'>
							<input name='totalauxalim' type='hidden' value='$_POST[totalauxalim]'>
							<input name='totalauxtra' type='hidden' value='$_POST[totalauxtra]'>
							<input name='totalhorex' type='hidden' value='$_POST[totalhorex]'>
							<input name='totaldevtot' type='hidden' value='$_POST[totaldevtot]'>
							<input name='totalibc' type='hidden' value='$_POST[totalibc]'>
							<input name='totalsalud' type='hidden' value='$_POST[totalsalud]'>
							<input name='totalpension' type='hidden' value='$_POST[totalpension]'>
							<input name='totalfondosolida' type='hidden' value='$_POST[totalfondosolida]'>
							<input name='totalretef' type='hidden' value='$_POST[totalretef]'>
							<input name='totalotrasreducciones' type='hidden' value='$_POST[totalotrasreducciones]'>
							<input name='totaldeductot' type='hidden' value='$_POST[totaldeductot]'>
							<input name='totalnetopago' type='hidden' value='$_POST[totalnetopago]'>
						</tr>";	
 						echo"</table>";
					}
					$oculto2 = $_POST[oculto2];
					if($_POST[oculto2] == '1')
					{
						$crit1=" ";
						$crit2=" ";
						echo "
						<table class='inicio' align='center' width='99%'>
							<tr><td colspan='20' class='titulos'>.: Resultados Busqueda: $ntr Empleados</td></tr>
							<tr>
								<td class='titulos2'>Id</td>
								<td class='titulos2' >SECTOR</td>
								<td class='titulos2' width='1%'>Vac<input type='checkbox' name='todos' value=''  onClick='' $chk></td>
								<td class='titulos2' >EMPLEADO</td>
								<td class='titulos2' width='2%'>Doc Id</td>
								<td class='titulos2' >SAL BAS</td>
								<td class='titulos2' >DIAS LIQ</td>
								<td class='titulos2' >Dias Novedad</td>
								<td class='titulos2' >DEVENGADO</td>
								<td class='titulos2' >AUX ALIM</td>
								<td class='titulos2' >AUX TRAN</td>
								<td class='titulos2' >HORAS EXTRAS</td>
								<td class='titulos2' >TOT DEV</td>
								<td class='titulos2' >SALUD</td>
								<td class='titulos2' >PENSION</td>
								<td class='titulos2' >F SOLIDA</td>
								<td class='titulos2' >RETE FTE</td>
								<td class='titulos2' >OTRAS DEDUC</td>
								<td class='titulos2' >TOT DEDUC</td>
								<td class='titulos2' >NETO PAG</td>
							</tr>";	
						$iter='zebra1';
						$iter2='zebra2';
						$con=1;
						$_POST[totaldevini]=$_POST[totalauxalim]=$_POST[totalauxtra]=$_POST[totalhorex]=$_POST[totaldevtot]=$_POST[totalsalud]=$_POST[totalpension]=$_POST[totalfondosolida]=$_POST[totalotrasreducciones]=$_POST[totaldeductot]=$_POST[totalnetopago]=0;
							$sqlrt="SELECT * FROM humnomina_det WHERE id_nom LIKE '%".$_POST[idcomp]."%'";
							$respt = mysql_query($sqlrt,$linkbd);
	 						while ($rowt =mysql_fetch_row($respt)) 
							{
								$empleado=buscatercero($rowt[1]);
								//$empleado= buscar_empleado($rowt[1]);
								//$empleado= $rowt[1];
								$sqlrn="select fondopensionestipo from terceros_nomina where cedulanit='$rowt[1]' ";
								$rown =mysql_fetch_row(mysql_query($sqlrn,$linkbd));
								$tipofondopension=$rown[0];
								echo "
								<tr class='$iter' style='text-transform:uppercase' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\">
									<td style='font-size:10px;'>$con</td>
									<td style='font-size:10px;'>$tipofondopension</td>
									<td style='font-size:10px;'><input type='checkbox' name='empleados[]' value='$row[12]'  onClick='marcar($row[12],$con);' $chk></td>
									<td style='font-size:10px;'>$empleado</td>
									<td style='font-size:10px;'>$rowt[1]</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[2],0)." </td>
									<td style='font-size:10px;'>$rowt[3]</td>
									<td style='font-size:10px;'></td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[4],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[6],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[7],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[8],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[9],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[10],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[12],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[14],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[15],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[16],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[17],0)."</td>
									<td style='text-align:right;font-size:10px;'>$".number_format($rowt[18],0)."</td>
									<input type='hidden' name='cont[]' value='".$con."'>
									<input type='hidden' name='empleados[]' value='".$empleado."'>
									<input type='hidden' name='dias[]' value='".$rowt[3]."'>
									<input type='hidden' name='basico[]' value='".$rowt[2]."'>
									<input type='hidden' name='deveng[]' value='".$rowt[4]."'>
									<input type='hidden' name='auxali[]' value='".$rowt[6]."'>
									<input type='hidden' name='auxtrans[]' value='".$rowt[7]."'>
									<input type='hidden' name='horas_ex[]' value='".$rowt[8]."'>
									<input type='hidden' name='totaldev[]' value='".$rowt[9]."'>
									<input type='hidden' name='ibc[]' value='".$rowt[5]."'>
									<input type='hidden' name='salud[]' value='".$rowt[10]."'>
									<input type='hidden' name='pension[]' value='".$rowt[12]."'>
									<input type='hidden' name='fsoli[]' value='".$rowt[14]."'>
									<input type='hidden' name='retefuen[]' value='".$rowt[15]."'>
									<input type='hidden' name='otrasded[]' value='".$rowt[16]."'>
									<input type='hidden' name='totaldev[]' value='".$rowt[17]."'>
									<input type='hidden' name='netopag[]' value='".$rowt[18]."'>

								</tr>
								";
								$con+=1;
								$aux=$iter;
								$iter=$iter2;
								$iter2=$aux;
								$_POST[totaldevini]=$_POST[totaldevini]+$rowt[4];
								$_POST[totalauxalim]=$_POST[totalauxalim]+$rowt[6];
								$_POST[totalauxtra]=$_POST[totalauxtra]+$rowt[7];
								$_POST[totalhorex]=$_POST[totalhorex]+$rowt[8];
								$_POST[totaldevtot]=$_POST[totaldevtot]+$rowt[9];
								$_POST[totalibc]=$_POST[totalibc]+$rowt[5];
								$_POST[totalsalud]=$_POST[totalsalud]+$rowt[10];
								$_POST[totalpension]=$_POST[totalpension]+$rowt[12];
								$_POST[totalfondosolida]=$_POST[totalfondosolida]+$rowt[14];
								$_POST[totalretef]=$_POST[totalretef]+$rowt[15];
								$_POST[totalotrasreducciones]=$_POST[totalotrasreducciones]+$rowt[16];
								$_POST[totaldeductot]=$_POST[totaldeductot]+$rowt[17];
								$_POST[totalnetopago]=$_POST[totalnetopago]+$rowt[18];
							}
						echo "
						<tr class='saludo3'>
							<td colspan='8'></td>
							<td style='text-align:right;'>$".number_format($_POST[totaldevini],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalauxalim],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalauxtra],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalhorex],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totaldevtot],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalsalud],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalpension],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalfondosolida],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalretef],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalotrasreducciones],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totaldeductot],0)."</td>
							<td style='text-align:right;'>$".number_format($_POST[totalnetopago],0)."</td>
							<input name='totaldevini' type='hidden' value='$_POST[totaldevini]'>
							<input name='totalauxalim' type='hidden' value='$_POST[totalauxalim]'>
							<input name='totalauxtra' type='hidden' value='$_POST[totalauxtra]'>
							<input name='totalhorex' type='hidden' value='$_POST[totalhorex]'>
							<input name='totaldevtot' type='hidden' value='$_POST[totaldevtot]'>
							<input name='totalibc' type='hidden' value='$_POST[totalibc]'>
							<input name='totalsalud' type='hidden' value='$_POST[totalsalud]'>
							<input name='totalpension' type='hidden' value='$_POST[totalpension]'>
							<input name='totalfondosolida' type='hidden' value='$_POST[totalfondosolida]'>
							<input name='totalretef' type='hidden' value='$_POST[totalretef]'>
							<input name='totalotrasreducciones' type='hidden' value='$_POST[totalotrasreducciones]'>
							<input name='totaldeductot' type='hidden' value='$_POST[totaldeductot]'>
							<input name='totalnetopago' type='hidden' value='$_POST[totalnetopago]'>
						</tr>";	
 						echo"</table>";
					}	
				?>
		</div>	    	
      </form>
</td></tr>     
</table>
</body>
</html>