<?php
require"comun.inc";
require"funciones.inc";
session_start();
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html" />
<meta http-equiv="X-UA-Compatible" content="IE=9" />
<title>:: SPID - Servicios Publicos</title>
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

function pdf()
{
document.form2.action="pdfbalance.php";
document.form2.target="_BLANK";
document.form2.submit(); 
document.form2.action="";
document.form2.target="";
}
</script>
<script type="text/javascript" src="css/calendario.js"></script>
<script type="text/javascript" src="css/programas.js"></script>
<link href="css/css2.css" rel="stylesheet" type="text/css" />
<link href="css/css3.css" rel="stylesheet" type="text/css" />
<?php titlepag();?>
</head>
<body>
<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
<span id="todastablas2"></span>
<table>
	<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>	 
	<tr><?php menu_desplegable("serv");?></tr>
<tr>
  <td colspan="3" class="cinta"><a href="serv-importapredial.php" ><img src="imagenes/add.png"  alt="Nuevo" /></a><img src="imagenes/guardad.png" alt="Guardar" /> <img src="imagenes/buscad.png" alt="Buscar" /> <a href="#" onClick="pdf()"><img src="imagenes/print.png" alt="imprimir"></a><a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a></td></tr>
</table>
<tr><td colspan="3" class="tablaprin"> 
 <form action="serv-importapredial.php" method="post" enctype="multipart/form-data" name="form2">
  <?php
  $vigusu=vigencia_usuarios($_SESSION[cedulausu]);
  ?>
    <table  align="center" class="inicio" >
      <tr >
        <td class="titulos" colspan="5">.: Importar Predial</td><td width="72" class="cerrar"><a href="serv-principal.php">Cerrar</a></td>
      </tr>   
       <tr> <td width="142"  class="saludo1">Seleccione Archivo: </td>
        <td width="273" >
          <input type="file" name="archivotexto" id="archivotexto"></td>        
        <td width="555" ><input name="vigencia" type="text" value="<?php  echo $vigusu;?>" size="4" readonly><input type="button" name="generar" value="Cargar" onClick="document.form2.submit()"><input name="oculto" type="hidden" value="1"></td>
       </tr>  	                 
    </table>
    
	<div class="subpantalla">
  <?php
  $vigusu=vigencia_usuarios($_SESSION[cedulausu]);
  //**** para sacar la consulta del balance se necesitan estos datos ********
  //**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
$oculto=$_POST['oculto'];
if($_POST[oculto])
{
	if(is_uploaded_file($_FILES['archivotexto']['tmp_name']))
	{
	 $archivo = $_FILES['archivotexto']['name'];
	$archivoF = "./archivos/$archivo";
	if(move_uploaded_file($_FILES['archivotexto']['tmp_name'],$archivoF))
		 {
		 //echo "El archivo se subio correctamente";
		 }
	}
$linkbd=conectar_bd();
//Borrar el balance de prueba anterior
//$sqlr="Delete from cuentas";
//mysql_query($sqlr,$linkbd);
$fich=$archivoF;
//echo "Archivo: $fich <br>";
$contenido = fopen($fich,"r+"); 
$exito=0;
$errores=0;
echo "<table class='inicio'>";
$i=0;
$enc=0;
$predial[]=array();
 while(!feof($contenido))
 { 
 $buffer = fgets($contenido,4096);
 $buffer=ereg_replace("[/*]", "", $buffer);
 $datos =  split("[\t\n\r;,'$'  ]+",$buffer);
//echo "<br>Linea ".trim($datos[0])." ".trim($datos[1])." ".trim($datos[2])." ".trim($datos[3])." " ;
//$arrayDatos = explode(",", $linea); 
//echo "<br>Linea ".implode(',', trim($datos)) ;
$tama=count($datos);
$pl=strlen($datos[1]);
//strpos($datos,"[' C ']",
//echo "c".$pl;

if(substr($datos[1],0,2)=='TA' && $enc==0)
{
	echo "<tr><td class='saludo1'>0</td>";
	$predial[0][0]=0;
    echo "<td class='saludo1'>$datos[1]</td>";
	$predial[0][1]=$datos[1];
    echo "<td class='saludo1'>$datos[2]</td>";
	$predial[0][2]=$datos[2];	
    echo "<td class='saludo1'>$datos[3]</td>";
	$predial[0][3]=$datos[3];	
    echo "<td class='saludo1'>$datos[4] $datos[5] $datos[6]</td>";
	$predial[0][4]=$datos[4]." ".$datos[5]." ".$datos[6];	
    echo "<td class='saludo1'>$datos[7]</td>";
	$predial[0][5]=$datos[7];		
    echo "<td class='saludo1'>$datos[8]</td>";
	$predial[0][6]=$datos[8];		
    echo "<td class='saludo1'>$datos[9]</td>";
	$predial[0][7]=$datos[9];		
    echo "<td class='saludo1'>$datos[10]</td>";		
	$predial[0][8]=$datos[10];		
	echo "<td class='saludo1'>$datos[11]</td>";
	$predial[0][9]=$datos[11];		
    echo "<td class='saludo1'>$datos[12]</td>";								
	$predial[0][10]=$datos[12];		
	echo "<td class='saludo1'>$datos[13]</td>";
	$predial[0][11]=$datos[13];		
    echo "<td class='saludo1'>$datos[14]$datos[15]$datos[16]$datos[17]$datos[18]$datos[19]$datos[20]$datos[21]</td>";			
	$predial[0][12]="$datos[14]$datos[15]$datos[16]$datos[17]$datos[18]$datos[19]$datos[20]$datos[21]";		
    echo "</tr>";
  $enc=1;
}

if(($pl==15 && substr($datos[1],0,2)=='00' || substr($datos[1],0,2)=='01') && $tama>7)
 {
	
echo "<tr><td class='saludo1'>$i</td>";
$i+=1;
	$predial[$i][0]=$i;	
$posicion=0;
 $nombre="";
	 $nombres="";
	 $cuenta=0;
$direcciones="";	 
$conc=1;
for($x=1;$x<$tama-1;$x++)
  { 
  //echo "<td>$x $nombres</td>";
   
    if($x>3 && ($datos[$x]!='C' && $datos[$x]!='N' && $datos[$x]!='X' ) && $nombre!='1')
	  {
		  $nombres=$nombres." ".$datos[$x];
		  $cuenta+=1;
		  //$nombre='1';
		 //echo "<td class='saludo1'>$nombres-----</td>";
	   }
	  else
	  {
		  if(($datos[$x]=='C' || $datos[$x]=='N' || $datos[$x]=='X' ) &&  $posicion<($x) &&  $nombre!='1')
		   {
			echo "<td class='saludo1'>$nombres</td>";
				$predial[$i][$conc]=$nombres;
				$conc+=1;		   		
			if(strlen($datos[$x-1])==1 || strlen($datos[$x-1])==0)
			 {
			echo "<td class='saludo1'>".$datos[$x-1]."</td>";
				$predial[$i][$conc]=$datos[$x-1];	
				$conc+=1;
			 }
			 else
			 {
			 echo "<td class='saludo1'></td>";
			 $predial[$i][$conc]="";	
				$conc+=1;
			 }
		    echo "<td class='saludo1'>$datos[$x] </td>";
			$predial[$i][$conc]=$datos[$x];	
				$conc+=1;
		    $posicion=$x;
		    $nombre="1";
		 	$nombres="";
   			}
	   else{
		     if(($tama-5)==$x ||($tama-4)==$x || ($tama-2)==$x || ($tama-3)==$x )
		     { 
			  if($x==($tama-5))
			   {echo "<td class='saludo1'>$direcciones</td>";
			   $predial[$i][$conc]=$direcciones;	
				$conc+=1;}
				 echo "<td class='saludo1'>$datos[$x]</td>";
				 $predial[$i][$conc]=$datos[$x];	
				$conc+=1;
			 }
			else
			 {
 				 if($x<4)
				   {
					   echo "<td class='saludo1'>$datos[$x]</td>";
					   $predial[$i][$conc]=$datos[$x];	
				$conc+=1;
				   }
				   else
				   {
				 if($x>=($posicion+2) && $x<($tama-3))
				 {
				 $direcciones=$direcciones." ".$datos[$x];				  
//				 echo "<td class='saludo1'>$datos[$x]</td>";
				 }
			     else
				 {
				 if($x==($tama-5))
				   {echo "<td class='saludo1'>$direcciones </td>";
				   $predial[$i][$conc]=$direcciones;	
				$conc+=1;}
				   else
				   {					 
				 echo "<td class='saludo1'>$datos[$x]</td>";
				 $predial[$i][$conc]=$datos[$x];	
				$conc+=1;
				   }
				 }
				   }
			  }
	   		 //	$nombres="";
		 	 //$nombre="";
			}
     	}
  }
  echo "</tr>";
 }
 //echo "<tr><td class='saludo1'><center>Se han Insertado con Exito: $exito <img src='imagenes/confirm.png' ></center></td></tr>"; 
 //echo "<tr><td class='saludo1'><center>Errores: $errores <img src='imagenes/alert.png' ></center></td></tr>"; 
}
 echo "</table>";
}
?> 
</div></form></td></tr>
<tr><td>
<table class="inicio">
<?php
$nt=count($predial[0]);
$nf=count($predial);
//echo "f:$nt C:$nf";
$ai=0;	
$na=0;	
$err=0;
for($nx=1;$nx<$nf;$nx++)
 {
	$sqlr="select count(*) from tesopredios where cedulacatastral='".$predial[$nx][1]."' and estado ='S'";
	$resp = mysql_query($sqlr,$linkbd);
	$ntr = mysql_fetch_row($resp);
	//echo "<br>$ntr $sqlr";
	if($ntr[0]==0)
	 {
		 $naval=ereg_replace("[.]","",$predial[$nx][12]);
	$sqlr2="insert into tesopredios (cedulacatastral,ord,tot,e,d,documento,nombrepropietario,direccion,ha,met2,areacon,avaluo,vigencia,estado) values ('".$predial[$nx][1]."','".$predial[$nx][2]."','".$predial[$nx][3]."','".$predial[$nx][5]."','".$predial[$nx][6]."','".$predial[$nx][7]."','".$predial[$nx][4]."','".$predial[$nx][8]."','".$predial[$nx][9]."','".$predial[$nx][10]."','".$predial[$nx][11]."',".$naval.",'".$vigusu."','S')"; 
	$na+=1;	
	 echo "<br><div class='saludo1'>$sqlr2</div>";
	//echo "$sqlr2";
		if(!mysql_query($sqlr2,$linkbd))
		 {
			$err+=1; 
		 }
		 else
		 {
	$sqlr="insert into tesoprediosavaluos (vigencia,codigocatastral,avaluo,pago,estado) values('".$vigusu."','".$predial[$nx][1]."',".$naval.",'N','S') ";
		mysql_query($sqlr,$linkbd);
		$ai+=1;	
		 }
	//echo "<br>$ntr $sqlr";
	 }
	 else
	  {
	  $naval=ereg_replace("[.]","",$predial[$nx][12]);
	  $sqlr="update tesopredios set vigencia='".$vigusu."', documento='".$predial[$nx][7]."', nombrepropietario='".$predial[$nx][7]."', ha='".$predial[$nx][4]."', met2='".$predial[$nx][8]."', areacon='".$predial[$nx][9]."', areacon='".$predial[$nx][10]."', avaluo=".$naval."  where codigocatastral='".$predial[$nx][1]."' ";
	  //echo "<br>$sqlr";
	  mysql_query($sqlr,$linkbd);		
	  $sqlr="insert into tesoprediosavaluos (vigencia,codigocatastral,avaluo,pago,estado) values('".$vigusu."','".$predial[$nx][1]."',".$naval.",'N','S') ";
	  // echo "<br>$sqlr";
	  mysql_query($sqlr,$linkbd);
	  $ai+=1;	
		//echo "<br>$ntr $sqlr";
	  }
	
	//echo "<tr> ";
//for ($x=0;$x<$nt;$x++)
  //{
 	//echo "<td class='saludo1'>".$predial[$nx][$x]."</td>";
   //}
   //echo"</tr>";
 }
 echo "<tr><td class='saludo1'>Avaluos Actualizados: $ai <img src='imagenes\confirm.png'></td></tr>";
  echo "<tr><td class='saludo1'>Nuevos Predios: $na <img src='imagenes\confirm.png'></td></tr>";
?>
</table>
</td></tr>      
</table>
</body>
</html>