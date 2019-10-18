<?php
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd=conectar_bd();	
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	header("Cache-control: private"); // Arregla IE 6
	date_default_timezone_set("America/Bogota");

	if (!isset($_POST[clasificacion])) {
		$_POST[clasificacion]='N';
		$_POST[tipo]='N';
		$_POST[grupo]='N';
	}
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Spid - Activos Fijos</title>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/calendario.js"></script>
		<script type="text/javascript" src="css/programas.js"></script>
<script>
function mostrar()
{	
	if (document.getElementById("cuerpo1").style.visibility == 'visible'){document.getElementById("cuerpo1").style.visibility= 'hidden';}
	else{document.getElementById("cuerpo1").style.visibility= 'visible';}  
}
function guardar()
{
	if(document.form2.periodo.value!='')
		{if (confirm("Esta Seguro de Guardar")){document.form2.oculto.value=2;document.form2.listar.value=2;document.form2.submit();}}
	else{alert('Seleccione un MES para realizar la Depreciaci�n');}
 }

function clasifica(formulario)
{
	//document.form2.action="presu-recursos.php";
	document.form2.submit();
}

function agregardetalle()
{
	if(document.form2.cuenta.value!=""  && document.form2.cc.value!="" ){document.form2.agregadet.value=1;document.form2.submit();}
 	else {alert("Falta informacion para poder Agregar");}
}

function eliminar(variable)
{
	if (confirm("Esta Seguro de Eliminar"))
  	{
		document.form2.elimina.value=variable;
		//eli=document.getElementById(elimina);
		vvend=document.getElementById('elimina');
		//eli.value=elimina;
		vvend.value=variable;
		document.form2.submit();
	}
}

function buscacta(e)
 {if (document.form2.cuenta.value!=""){document.form2.bc.value='1';document.form2.submit();}}

function buscacc(e)
 {if (document.form2.cc.value!=""){document.form2.bcc.value='1';document.form2.submit();}}

function validar2()
{
	//   alert("Balance Descuadrado");
	document.form2.oculto.value=2;
	document.form2.action="presu-concecontablesconpes.php";
	document.form2.submit();
}

function validar(){document.form2.submit();}

function creaplaca()
{
	clasi=document.getElementById("clasificacion").value;	
	grup=document.getElementById("grupo").value;	
	cons=document.getElementById("consecutivo").value;	;
	document.getElementById("placa").value=clasi+'-'+grup+'-'+cons;
	//document.form2.submit();
}

function agregardetalle()
{
 	if(document.form2.cuentadeb.value!=""  && document.form2.cc.value!="" ){document.form2.agregadet.value=1;document.form2.submit();}
 	else {alert("Falta informacion para poder Agregar");}
}

function buscaract()
{
	//alert("Balance Descuadrado");
	document.form2.listar.value=2;
	document.form2.submit();
}
</script>

<?php titlepag();?>
</head>
<body>
<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
<span id="todastablas2"></span>
<table>
   	<tr><script>barra_imagenes("acti");</script><?php cuadro_titulos();?></tr>
    <tr><?php menu_desplegable("acti");?></tr>
	<tr>
		<td colspan="3" class="cinta">
			<a href="acti-reporteactivos.php" class="mgbt"><img src="imagenes/add.png"  title="Nuevo"/></a>
			<a href="#" onClick="guardar()" class="mgbt"><img src="imagenes/guarda.png"  title="Guardar" /></a>
			<a href="acti-reporteactivos.php" class="mgbt"><img src="imagenes/busca.png"  title="Buscar"/></a>
			<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
			<a href="#" onClick="mypop=window.open('acti-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva Ventana"></a>
			<a href="<?php echo "acti-reporteactivoscsv.php?clasificacion=".$_POST[clasificacion]."&tipo=".$_POST[tipo]."&grupo=".$_POST[grupo]."&fecha1=".$_POST[fecha1]."&fecha2=".$_POST[fecha2]; ?>" target="_blank" class="mgbt"><img src="imagenes/csv.png"  title="csv"></a>
		</td>
	</tr>
</table>
<?php
$vigencia=date(Y);
$vs=" ";
if(!$_POST[oculto])
{
 		 $fec=date("d/m/Y");
		 $_POST[fecha]=$fec; 	
 	 	 $_POST[vigencia]=$vigencia;
		 $_POST[vigdep]=$vigencia;		 	  			 
		 $_POST[valor]=0;	
		 $vs=" style=visibility:visible";	 		 
		  } 				  
?>
 <form name="form2" method="post" action=""> 
<?php //**** busca cuenta
  			if($_POST[bc]=='1')
			 {
			  $nresul=buscacuenta($_POST[cuenta]);
			  if($nresul!='')
			   {
			  $_POST[ncuenta]=$nresul;
  	
			  }
			 else
			 {
			  $_POST[ncuenta]="";
			  }
			 }
			  //**** busca centro costo
  			if($_POST[bcc]=='1')
			 {
			  $nresul=buscacentro($_POST[cc]);
			  if($nresul!='')
			   {
			  $_POST[ncc]=$nresul;
  	
			  }
			 else
			 {
			  $_POST[ncc]="";
			  }
			 }
			 ?>
	<table class="inicio" align="center"  >
      <tr >
        <td class="titulos" colspan="10">.: Reporte de Activos</td>
        <td  class="cerrar" ><a href="acti-principal.php">Cerrar</a></td>
      </tr>
		<tr>
			<td class="saludo1" style="width:8%;">Fecha Inicial:</td>
       		<td style="width:9%;"><input type="text" name="fecha1" value="<?php echo $_POST[fecha1]?>" maxlength="10"  onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"  id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;" title="DD/MM/YYYY"/>&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;"/></a></td>
       		<td class="saludo1" style="width:8%;">Fecha Final:</td>
       		<td style="width:9%;"><input name="fecha2" type="text" value="<?php echo $_POST[fecha2]?>" maxlength="10"  onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"  id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;" title="DD/MM/YYYY"/>&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971546');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;"/></a></td>
		</tr>
      <tr>    
        <td class="saludo1" style="width:5%;">.: Clase:</td>
                    <td style="width:20%">
						<select id="clasificacion" name="clasificacion" onChange="document.form2.submit()" style="width:100%">
							<option value="">...</option>
							<?php
							$sqlr="SELECT * from actipo where niveluno='0' and estado='S'";
							$resp = mysql_query($sqlr,$linkbd);
							while ($row =mysql_fetch_row($resp)) 
							{
								echo "<option value=$row[0] ";
								$i=$row[0];
								if($i==$_POST[clasificacion])
								{
									echo "SELECTED";
								}
								echo ">".$row[0].' - '.strtoupper($row[1])."</option>";	  
							}
							?>
						</select>
						<input type="hidden" name="clasificacion2" id="clasificacion2" value="<?php echo $_POST[clasificacion]?>" onKeyUp="return tabular(event,this)"/>
					</td>    
					<td class="saludo1" style="width:5%;">.: Grupo:</td>
					<td style="width:20%">
						<select id="grupo" name="grupo" onChange="document.form2.submit()" style="width:100%">
							<option value="">...</option>
							<?php
							$sqlr="SELECT * from actipo where niveluno='$_POST[clasificacion]' and estado='S'";
							$resp = mysql_query($sqlr,$linkbd);
							while ($row=mysql_fetch_row($resp)) 
							{
								echo "<option value=$row[0] ";
								$i=$row[0];
								if($i==$_POST[grupo])
								{
									echo "SELECTED";
								}
								echo ">".$row[0].' - '.strtoupper($row[1])."</option>";	  
							}
							?>
						</select>
						<input type="hidden" name="grupo2" id="grupo2" value="<?php echo $_POST[grupo]?>" onKeyUp="return tabular(event,this)"/>
					</td>
					<td class="saludo1" style="width:5%;">.: Tipo:</td>
             		<td style="width:20%">
             			<select id="tipo" name="tipo" onChange="document.form2.submit()" style="width:100%">
							<option value="">...</option>
							<?php
								$sqlr="SELECT * from actipo where niveluno='$_POST[grupo]' and niveldos='$_POST[clasificacion]' and estado='S'";
								$resp = mysql_query($sqlr,$linkbd);
								while ($row =mysql_fetch_row($resp)) 
								{
									echo "<option value=$row[0] ";
									$i=$row[0];
									if($i==$_POST[tipo])
									{
										echo "SELECTED";
										$_POST[nombre] = $row[1];
									}
									echo ">".$row[0].' - '.strtoupper($row[1])."</option>";	  

								}
							?>
						</select>
						<input type="hidden" name="tipo2" id="tipo2" value="<?php echo $_POST[tipo]?>" onKeyUp="return tabular(event,this)"/>
						<input type="hidden" name="nombre" id="nombre" value="<?php echo $_POST[nombre]?>" onKeyUp="return tabular(event,this)"/>
             		</td>
          <input name="oculto" type="hidden" value="1"><input name="listar" type="hidden" value="1"></td><td><input type="button" name="buscar" value="Buscar" onClick="buscaract()"></td>
		 </tr>          
    </table>    
   	<div class="subpantalla" style="height:62%; width:99.6%;">
   	<table class="inicio">
   		<tr><td class="titulos" colspan="18">Listado de Activos</td></tr>
   		<tr>
		   <td class="titulos2">No</td>
		   <td class="titulos2">Placa</td>
		   <td class="titulos2">Fecha Activacion</td>
		   <td class="titulos2">Fecha Compra</td>
		   <td class="titulos2">Nombre</td>
		   <td class="titulos2">Clasificacion</td>
		   <td class="titulos2">Grupo</td>
		   <td class="titulos2">Tipo</td>
		   <td class="titulos2">Ref.</td>
		   <td class="titulos2">Mod.</td>
		   <td class="titulos2">Serial</td>
		   <td class="titulos2">Origen</td>
		   <td class="titulos2">Valor</td>
		   <td class="titulos2">Valor Depreciado</td>
		   <td class="titulos2">Valor de Correccion</td>
		   <td class="titulos2">Valor por Depreciar</td>
		   <td class="titulos2">Fecha Ultima Depre</td>
		</tr>   
   <?php
   if($_POST[listar]=='2')
    {
	   	if($_POST[clasificacion]!=''){$criterio=" and clasificacion='$_POST[clasificacion]'";}
	   	if($_POST[tipo]!='') {$criterio2=" and tipo='$_POST[tipo]'";}
	   	if($_POST[grupo]!='') {$criterio3=" and grupo='$_POST[grupo]'";}
	   	if($_POST[fecha1]!='') 
		{
			$fech1=split("/",$_POST[fecha1]);
			$f1=$fech1[2]."-".$fech1[1]."-".$fech1[0];
			if($_POST[fecha2]!='')
			{
				$fech2=split("/",$_POST[fecha2]);
				$f2=$fech2[2]."-".$fech2[1]."-".$fech2[0];
				$criterio4=" AND fechacom between '$f1' AND '$f2'";
			}
			else{$criterio4=" AND fechacom >= '$f1'";}
		}
	   	else if($_POST[fecha2]!='') 
		{
			$fech2=split("/",$_POST[fecha2]);
			$f2=$fech2[2]."-".$fech2[1]."-".$fech2[0];
			$criterio4=" AND fechacom <= '$f2'";
		}
		else{$criterio4="";}
		
	   	
		$fechadep=$_POST[vigdep].'-'.$_POST[periodo].'-01';
	 	$linkbd=conectar_bd();
		$sqlr="SELECT * FROM acticrearact_det WHERE estado='S'  $criterio $criterio3 $criterio2 $criterio4 	ORDER BY placa";
		$row = view($sqlr);
		$resp = mysql_query($sqlr,$linkbd);
		$tama=count($row);
		$con=1;
		$co="zebra1";
		$co2='zebra2';
		$cuentas[]=array();
		$sumavalor=0;
		$sumavalordep=0;
		$sumaxvalordep=0;
		$sumavalordepmen=0;
		$vector_origen = consultar_origen();

		while($con<=$tama)
		{
			$cuentas[$row[$con-1]['clasificacion']][0]=$row[$con-1]['clasificacion'];
			$cuentas[$row[$con-1]['clasificacion']][1]+=$row[$con-1]['valdepmen'];	
			$cuentas[$row[$con-1]['clasificacion']][2]=$row[$con-1]['cc'];
			
			$sqlr = "Select nombre from actipo where tipo='1' and codigo='".$row[$con-1][clasificacion]."' and estado='S'";
			$resp = mysql_query($sqlr,$linkbd);
			$cla = mysql_fetch_row($resp);

			$sqlr = "Select nombre from actipo where tipo='2' and niveluno='".$row[$con-1][clasificacion]."' and codigo='".$row[$con-1][grupo]."' and estado='S'";
			$resp = mysql_query($sqlr,$linkbd);
			$gru = mysql_fetch_row($resp);
		 
			$sqlr = "Select nombre from actipo where tipo='3' and niveluno='".$row[$con-1][grupo]."' and niveldos='".$row[$con-1][clasificacion]."' and codigo='".$row[$con-1][tipo]."' and estado='S'";
			$resp = mysql_query($sqlr,$linkbd);
			$tip = mysql_fetch_row($resp);
		 
			$agesdep=$row[$con-1]['nummesesdep'];
			$fechacorte='2013-09-30';		
			$fechareg=$row[$con-1]['fechact'];			
			$meses=diferenciamesesfechas($fechareg,$fechacorte);
			$valordep=0;
			$sqlrDep = "SELECT SUM(valdep) FROM actidepactivo_det WHERE placa='".$row[$con-1][placa]."'";
			$rowDep = view($sqlrDep);
			//var_dump($rowDep);
			$valordep = $rowDep[0]["SUM(valdep)"];
			$valorcorrec=$row[$con-1]['valorcorrec'];
			$valoract=$row[$con-1]['valor'];
			$valdepmen=$row[$con-1]['valdepmen'];
			if($meses<$agesdep)
			{
				$mesesdep=$row[$con-1]['mesesdepacum'];
				$fechadep=sumamesesfecha($row[$con-1]['fechact'],$mesesdep);	
				//$valordep=$row[$con-1]['valdepact'];
			}
			else
			{
				$mesesdep=$row[$con-1]['mesesdepacum']	;  
				$fechadep=sumamesesfecha($row[$con-1]['fechact'],$mesesdep);
				//$valordep=$row[$con-1]['valdepact'];
			}
			$valxdep=round($valoract-$valordep,2);
			echo "<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" >
			<td>$con</td>
			<td>".$row[$con-1]['placa']."</td>
			<td>".$row[$con-1]['fechacom']."</td>
			<td>".$row[$con-1]['fechacom']."</td>
			<td>".$row[$con-1]['nombre']."</td>
			<td>".$cla[0]."</td>
			<td>".$gru[0]."</td>
			<td>".$tip[0]."</td>
			<td>".$row[$con-1]['referencia']."</td>
			<td>".$row[$con-1]['modelo']."</td>
			<td>".$row[$con-1]['serial']."</td>
			<td>".$vector_origen['0'.$row[$con-1]['origen']]."</td>
			<td style='text-align:right;'>".number_format($valoract,2,',','.')."</td>
			<td style='text-align:right;'>".number_format($valordep,2,',','.')."</td>
			<td style='text-align:right;'>".number_format($valorcorrec,2,',','.')."</td>
			<td style='text-align:right;'>".number_format($valxdep,2,',','.')."</td>
			<td>$fechadep</td></tr>";	

			$con+=1;
			$aux=$co;
			$co=$co2;
			$co2=$aux;
			$sumavalor+=$valoract;
			$sumavalordep+=$valordep;
			$sumavalorcorrec+=$valorcorrec;
			$sumaxvalordep+=$valxdep;
			$sumavalordepmen+=$valdepmen;
		}		
		echo "<tr class='$co' style='text-align:right;'><td colspan='12'>TOTALES:  ".($con-1)."</td><td>".number_format($sumavalor,2,',','.')."</td><td>".number_format($sumavalordep,2,',','.')."</td><td>".number_format($sumavalorcorrec,2,',','.')."</td><td>".number_format($sumaxvalordep,2,',','.')."</td><td>".number_format($sumavalordepmen,2,',','.')."</td><td></td></tr>";

	}
   ?>
   </table>
   </div>
</form>
</body>
</html>