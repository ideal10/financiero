<?php
require"comun.inc";
require"funciones.inc";
require"serviciospublicos.inc";
session_start();
?>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html" />
<meta http-equiv="X-UA-Compatible" content="IE=9" />
<title>:: SPID - Servicios Publicos</title>
<script>
//************* ver reporte ************
function verep(idfac)
{document.form1.oculto.value=idfac;document.form1.submit();}
//************* genera reporte ************
function genrep(idfac)
{document.form2.oculto.value=idfac;document.form2.submit();}

function buscacta(e)
 {
	if (document.form2.cuenta.value!="")
	{document.form2.bc.value='1';document.form2.submit();}
 }

function validar()
{	
	if (isNaN(form2.numero.value))
		{alert ("Solo se pueden digitar numeros");
			form2.numero.focus();}
	if (form2.numero.value=="")
		{alert ("Por favor digite un Ciclo");
			form2.numero.focus();}						
	if(form2.numero.value!="")
		{document.form2.oculto.value='1'
		document.form2.submit();}
}

function buscaciclo(e)
 {
	if (document.form2.numero.value!="")
	{document.form2.bt.value='1';
		document.form2.submit();}
 }

function agregardetalle()
{
if(document.form2.numero.value!="" &&  document.form2.valor.value>0 &&  document.form2.banco.value!=""  )
{ 
				document.form2.agregadet.value=1;
	//			document.form2.chacuerdo.value=2;
				document.form2.submit();
 }
 else {
 alert("Falta informacion para poder Agregar");
 }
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
//************* genera reporte ************
function guardar()
{

if (document.form2.fecha.value!='')
  {
	if (confirm("Esta Seguro de Guardar"))
  	{document.form2.oculto.value=2;document.form2.submit();}
  }
  else{
  alert('Faltan datos para completar el registro');
  	document.form2.fecha.focus();
  	document.form2.fecha.select();
  }
}

function pdf()
{
document.form2.action="pdfsubsidios.php";
document.form2.target="_BLANK";
document.form2.submit(); 
document.form2.action="";
document.form2.target="";
}
</script>
<script type="text/javascript" src="css/programas.js"></script>
<script type="text/javascript" src="css/calendario.js"></script>
<link href="css/css2.css" rel="stylesheet" type="text/css" />
<link href="css/css3.css" rel="stylesheet" type="text/css" />
</head>
<body>
<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
<span id="todastablas2"></span>
<table>
	<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>	 
	<tr><?php menu_desplegable("serv");?></tr>
<tr>
  <td colspan="3" class="cinta"><a href="serv-reportesubs.php" ><img src="imagenes/add.png" alt="Nuevo" /></a> <img src="imagenes/guardad.png" alt="Guardar" /> <img src="imagenes/buscad.png" alt="Buscar" /></a> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a><a href="<?php echo "archivos/".$_SESSION[usuario]."reportesubsidio.csv"; ?>" target="_blank"><img src="imagenes/csv.png"  alt="csv"></a><a href="#" onClick="pdf()"><img src="imagenes/print.png" alt="imprimir"></a></td></tr>	
</table><tr><td colspan="3" class="tablaprin"> 
 <form name="form2" method="post" action="serv-reportesubs.php">
<table  class="inicio" align="center" >
      <tr >
        <td class="titulos" colspan="10">:. Buscar Subsidios </td>
        <td width="139" class="cerrar" ><a href="serv-principal.php">Cerrar</a></td>
      </tr>
      <tr >
        <td width="70" class="saludo1">Ciclo:</td>
        <td ><input name="numero" type="text" id="numero" value="<?php echo $_POST[numero]; ?>" onBlur="buscaciclo()" >
        <?php
			if($_POST['bt']=='1')
			{
			  $fila=buscames($_POST[numero]);
			  $_POST[mes1] = $fila[0];
			  $_POST[mes_final1] = $fila[1];
			 }
			if 
			($_POST[numero]!=""){

			//Variables para cambiar el numero de mes	
			if($_POST[mes1] =="1") { $mes= "ENERO";}
			if($_POST[mes1] =="2") { $mes= "FEBRERO";}
			if($_POST[mes1]=="3") { $mes= "MARZO";}
			if($_POST[mes1] =="4") { $mes= "ABRIL";}
			if($_POST[mes1] =="5") { $mes= "MAYO";}
			if($_POST[mes1] =="6") { $mes= "JUNIO";}
			if($_POST[mes1] =="7") { $mes= "JULIO";}
			if($_POST[mes1] =="8") { $mes= "AGOSTO";}
			if($_POST[mes1] =="9") { $mes= "SEPTIEMBRE";}
			if($_POST[mes1] =="10") { $mes= "OCTUBRE";}
			if($_POST[mes1] =="11") { $mes= "NOVIEMBRE";}
			if($_POST[mes1] =="12") { $mes= "DICIEMBRE";}

			//Variables para cambiar el numero de mesfinal
			if($_POST[mes_final1] =="1") { $mesfinal= "ENERO";}
			if($_POST[mes_final1] =="2") { $mesfinal= "FEBRERO";}
			if($_POST[mes_final1] =="3") { $mesfinal= "MARZO";}
			if($_POST[mes_final1] =="4") { $mesfinal= "ABRIL";}
			if($_POST[mes_final1] =="5") { $mesfinal= "MAYO";}
			if($_POST[mes_final1] =="6") { $mesfinal= "JUNIO";}
			if($_POST[mes_final1] =="7") { $mesfinal= "JULIO";}
			if($_POST[mes_final1] =="8") { $mesfinal= "AGOSTO";}
			if($_POST[mes_final1] =="9") { $mesfinal= "SEPTIEMBRE";}
			if($_POST[mes_final1] =="10") { $mesfinal= "OCTUBRE";}
			if($_POST[mes_final1] =="11") { $mesfinal= "NOVIEMBRE";}
			if($_POST[mes_final1] =="12") { $mesfinal= "DICIEMBRE";}

			$_POST[mes] = $mes;
			$_POST[mesfinal] = $mesfinal;
		}
		?>
        <input type="hidden" value="0" name="bt">
        </td>
         <td width="70" class="saludo1">Mes Inicial: </td>
          <td>
          	<input name="mes" type="text" value="<?php echo $_POST[mes] ?>" >
            <input name="mes1" type="hidden" value="<?php echo $_POST[mes1] ?>" >
          </td>
        <td width="70" class="saludo1">Mes Final: </td>
          <td>
          <input name="mesfinal" type="text" value="<?php echo $_POST[mesfinal] ?>" >
          <input name="mes_final1" type="hidden" value="<?php echo $_POST[mes_final1] ?>" >
          </td>  
        <td width="70" class="saludo1">Servicio: </td>
        <td><select name="select_servicio" id"select_servicio"> 
            <option value="">::: Seleccione Servicio ::: </option>
            <option value="01">SP - SERVICIO DE ACUEDUCTO </option>
            <option value="02">SP - SERVICIO DE ALCANTARILLADO </option>
            <option value="03">SP - SERVICIO DE ASEO </option>
            </select>  
         </td>
         <td width="70" class="saludo1">Estrato: </td>
        <td><select name="select_estrato" id="select_estrato"> 
            <option value="">::: Seleccione Estrato ::: </option>
            <option value="11">11 - UNO </option>
            <option value="12">12 - DOS </option>
            <option value="13">13 - TRES </option>
            </select>
          <input name="oculto" type="hidden" value="0">  
         </td>  
        <td><input type="button" name="buscar" id="buscar" value="  Buscar  " onClick="validar()"></td>    
        </tr>                      
    </table>     <div class="subpantalla">
      <?php
	  $vigusu=vigencia_usuarios($_SESSION[cedulausu]);
	  $oculto=$_POST[oculto];
	  if($_POST[oculto]=='1')
		{
         $crit1=" ";
         $con=1;

$crit2 = "where servliquidaciones_det.id_liquidacion=servliquidaciones.id_liquidacion and servliquidaciones.liquidaciongen=servliquidaciones_gen.id_cab and servliquidaciones_det.servicio LIKE '%".$_POST[select_servicio]."%'";
$crit3 = "and servliquidaciones_det.estrato LIKE '%".$_POST[select_estrato]."%'";
$crit4 = "and servliquidaciones_gen.id_cab = ".$_POST[numero]."";
$crit5 = "group by servicio, estrato order by servicio";
$sqlr1="select DISTINCT servliquidaciones_gen.id_cab, servliquidaciones_det.servicio, servliquidaciones_det.estrato, 
		sum(subsidio), servliquidaciones_gen.vigencia  from servliquidaciones_det, servliquidaciones, servliquidaciones_gen ".$crit2." ".$crit3." ".$crit4." ".$crit5."";		
$linkbd=conectar_bd();
$resp1 = mysql_query($sqlr1,$linkbd);
$ntr = mysql_num_rows($resp1);
//echo  "sq:".$sqlr1;
echo "<table class='inicio' align='center' ><tr><td colspan='6' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='2'>Ingresos Encontrados: $ntr</td></tr><tr><td width='150' class='titulos2'>Ciclo</td><td width='150' class='titulos2'>Mes Inicial</td><td width='150' class='titulos2'>Mes Final</td><td class='titulos2'>Servicio</td><td class='titulos2'>Estrato</td><td class='titulos2'>Subsidio Total</td></tr>";	
$iter='saludo1';
$iter2='saludo2';
$namearch="archivos/".$_SESSION[usuario]."reportesubsidio.csv";
$Descriptor1 = fopen($namearch,"w+"); 
fputs($Descriptor1,"CICLO;MES INICIAL;MES FINAL;SERVICIO;ESTRATO;SUBSIDIO FINAL;VIGENCIA\r\n");
$total=0;
 while ($row =mysql_fetch_row($resp1)) 
 {	
	 $servicios = buscar_servicio($row[1]);
     $estratos = buscaestrato_servicios($row[2]);

	echo "<tr class='$iter' style='text-transform:uppercase' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\"><td >$row[0]</td><td>$_POST[mes]</td><td>$_POST[mesfinal]</td><td>$servicios</td><td>$estratos</td><td>$row[3]";
	echo "<input type='hidden' name='ciclos[]' value= '".$row[0]."'><input type='hidden' name='meses[]' value= '".$_POST[mes]."'><input type='hidden' name='mesesfinal[]' value= '".$_POST[mesfinal]."'><input type='hidden' name='servicios[]' value= '".$servicios."'><input type='hidden' name='estratos[]' value= '".$estratos."'><input type='hidden' name='subsidios[]' value= '".$row[3]."'><input type='hidden' name='tsubsidios[]' value= '".$row[3]."'><input type='hidden' name='vigencia' value= '".$row[4]."'></td></tr>";
	
	fputs($Descriptor1,$row[0].";".$_POST[mes].";".$_POST[mesfinal].";".$servicios.";".$estratos.";".$row[3].";".$row[4]."\r\n");
	 $con+=1;
	 $aux=$iter;
	 $iter=$iter2;
	 $iter2=$aux;
	 $total+=$row[3];
 }
 fclose($Descriptor1);
 echo "<tr><td colspan='5'></td><td>".number_format($total,2,",",".")."</td></tr>";
 echo"</table>";
}
?></div>
 <br><br></form>
</td></tr>     
</table>
</body>
</html>