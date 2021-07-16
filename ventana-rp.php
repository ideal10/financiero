<?php 
	require "comun.inc";
	require "funciones.inc";
    require "head.php";
	session_start();
	$linkbd=conectar_v7();	
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	header("Cache-control: private");
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<title>:: IDEAL 10 </title>
		<?php titlepag();?>
        <script>
            function posrp(numrp)
			{
				parent.document.form2.rp.value = numrp;
				parent.document.form2.rp.focus();		
				parent.despliegamodal2("hidden");
			}

			function buscarbotonfiltro()
            {
                if((document.form2.fecha1.value != "" && document.form2.fecha2.value == "") || (document.form2.fecha1.value == "" && document.form2.fecha2.value != "")){
                    alert("Falta digitar fecha");
                }else{
                    document.getElementById('numpos').value=0;
                    document.getElementById('nummul').value=0;
                    document.form2.submit();
                }
                
            }
        </script>
	</head>
	<body>
		<form name="form2" method="post">
			<?php
				if($_POST['oculto']==""){
                    $_POST['numpos']=0;
                    $_POST['numres']=10;
                    $_POST['nummul']=0;
                }
		 	 ?>
			<table  class="inicio ancho" style="width:99.4%;" >
	  			<tr>
					<td class="titulos" colspan="9" width="100%">:: Buscar RP</td>
					<td class="boton02" onClick="parent.despliegamodal2('hidden');" >Cerrar</td>
				</tr>
	  			<tr>
					<td class="saludo1" style="width:4cm;">N&uacute;mero o nombre:</td>
	   				<td><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'];?>" style="width:60%;"/></td>
					<td class="saludo1">Fecha inicial:</td>
                    <td><input name="fecha1" type="text" value="<?php echo $_POST['fecha1']?>" maxlength="8"  onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"  id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;height:30px;" title="DD/MM/YYYY" placeholder="DD/MM/YYYY"/>&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut"/></td>
                    <td class="saludo1">Fecha final:</td>
                    <td><input name="fecha2" type="text" value="<?php echo $_POST['fecha2']?>" maxlength="8"  onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"  id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;height:30px;" title="DD/MM/YYYY" placeholder="DD/MM/YYYY"/>&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" title="Calendario" class="icobut"/></td>
					<td style="padding-bottom:0px;"><em class="boton02" onClick="buscarbotonfiltro();">Buscar</em></td>
	   			</tr>
			</table> 
			<input type="hidden" name="oculto" id="oculto" value="1"/>
			<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres'];?>"/>
			<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos'];?>"/>
			<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul'];?>"/>
			<div class="subpantalla" style="height:83.5%; width:99%; overflow-x:hidden;">
				<?php
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha1'],$fecha);
					$fechai="$fecha[3]-$fecha[2]-$fecha[1]";
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'],$fecha);
					$fechaf="$fecha[3]-$fecha[2]-$fecha[1]";

					$crit1=" ";

					if ($_POST['nombre']!=""){$crit1="AND concat_ws(' ', consvigencia, detalle) LIKE '%$_POST[nombre]%'";}

					$sqlr="SELECT consvigencia, detalle, vigencia, fecha FROM ccpetrp where estado='S' $crit1 ";
					if(isset($_POST['fecha1']) && isset($_POST['fecha2'])){
						if(!empty($_POST['fecha1']) && !empty($_POST['fecha2'])){
							$sqlr="SELECT consvigencia, detalle, vigencia, fecha FROM ccpetrp WHERE estado = 'S' $crit1 AND fecha BETWEEN '$fechai' AND '$fechaf' ORDER BY consvigencia ASC";
						}
					}
					
					$resp = mysqli_query($linkbd,$sqlr);
					$_POST['numtop']=mysqli_num_rows($resp);
					$nuncilumnas=ceil($_POST['numtop']/$_POST['numres']);
					
                    $cond2="";
					if ($_POST['numres']!="-1"){
                        $cond2="LIMIT $_POST[numpos], $_POST[numres]";
                    }

					$sqlr = "SELECT rp.consvigencia, rp.detalle, rp.vigencia, rp.fecha FROM ccpetrp AS rp WHERE NOT EXISTS (SELECT 1 FROM ccpetdc AS dc WHERE rp.consvigencia = dc.consvigencia) $crit1 ORDER BY consvigencia $cond2";
					if(isset($_POST['fecha1']) && isset($_POST['fecha2'])){
						if(!empty($_POST['fecha1']) && !empty($_POST['fecha2'])){
							$sqlr="SELECT rp.consvigencia, rp.detalle, rp.vigencia, rp.fecha FROM ccpetrp AS rp WHERE NOT EXISTS (SELECT 1 FROM ccpetdc AS dc WHERE rp.consvigencia = dc.consvigencia) $crit1 AND fecha BETWEEN '$fechai' AND '$fechaf' ORDER BY consvigencia $cond2";
						}
					}

					$resp = mysqli_query($linkbd,$sqlr);
                    $con=1;
					$numcontrol=$_POST['nummul']+1;

					if(($nuncilumnas==$numcontrol)||($_POST['numres']=="-1"))
					{
						$imagenforward="<img src='imagenes/forward02.png' style='width:17px;cursor:default;'>";
						$imagensforward="<img src='imagenes/skip_forward02.png' style='width:16px;cursor:default;'>";
					}
					else 
					{
						$imagenforward="<img src='imagenes/forward01.png' style='width:17px;cursor:pointer;' title='Siguiente' onClick='numsiguiente()'>";
						$imagensforward="<img src='imagenes/skip_forward01.png' style='width:16px;cursor:pointer;' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
					}
					if(($_POST['numpos']==0)||($_POST['numres']=="-1"))
					{
						$imagenback="<img src='imagenes/back02.png' style='width:17px;cursor:default;'>";
						$imagensback="<img src='imagenes/skip_back02.png' style='width:16px;cursor:default;'>";
					}
					else
					{
						$imagenback="<img src='imagenes/back01.png' style='width:17px;cursor:pointer;' title='Anterior' onClick='numanterior();'>";
						$imagensback="<img src='imagenes/skip_back01.png' style='width:16px;cursor:pointer;' title='Inicio' onClick='saltocol(\"1\")'>";
					}
					echo "
					<table class='inicio' align='center' width='99%'>
						<tr>
							<td colspan='3' class='titulos'>.: Resultados Busqueda:</td>
							<td class='submenu'>
								<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
									<option value='10'"; if ($_POST['renumres']=='10'){echo 'selected';} echo ">10</option>
									<option value='20'"; if ($_POST['renumres']=='20'){echo 'selected';} echo ">20</option>
									<option value='30'"; if ($_POST['renumres']=='30'){echo 'selected';} echo ">30</option>
									<option value='50'"; if ($_POST['renumres']=='50'){echo 'selected';} echo ">50</option>
									<option value='100'"; if ($_POST['renumres']=='100'){echo 'selected';} echo ">100</option>
									<option value='-1'"; if ($_POST['renumres']=='-1'){echo 'selected';} echo ">Todos</option>
								</select>
							</td>
						</tr>
						<tr><td colspan='4'>RP encontrados: $_POST[numtop]</td></tr>
						<tr>
							<td class='titulos2' style='width:40'><center>N&deg; RP</center></td>
							<td class='titulos2' ><center>DETALLE</center></td>
							<td class='titulos2' ><center>VIGENCIA</center></td>
							<td class='titulos2' style='width:80' ><center>FECHA</center></td>
	
						</tr>";	
					$iter='saludo1a';
					$iter2='saludo2';
					while ($row =mysqli_fetch_row($resp)) 
					{
						$con2=$con+ $_POST['numpos'];

						echo "
						<tr class='$iter' onClick=\"javascript:posrp('$row[0]')\">
							<td>".strtoupper(iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"]."//TRANSLIT",$row[0]))."</td>
							<td>".strtoupper(iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"]."//TRANSLIT",$row[1]))."</td>
							<td>".strtoupper(iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"]."//TRANSLIT",$row[2]))."</td>
							<td>".strtoupper(iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"]."//TRANSLIT",$row[3]))."</td>
						</tr>";
						$con+=1;
						$aux=$iter;
						$iter=$iter2;
						$iter2=$aux;
					}
					if ($_POST['numtop']==0)
					{
						echo "
						<table class='inicio'>
							<tr>
								<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda $tibusqueda<img src='imagenes\alert.png' style='width:25px'></td>
							</tr>
						</table>";
					}
 					echo"
						</table>
						<table class='inicio'>
							<tr>
								<td style='text-align:center;'>
									<a>$imagensback</a>&nbsp;
									<a>$imagenback</a>&nbsp;&nbsp;";
					if($nuncilumnas<=9){$numfin=$nuncilumnas;}
					else{$numfin=9;}
					for($xx = 1; $xx <= $numfin; $xx++)
					{
						if($numcontrol<=9){$numx=$xx;}
						else{$numx=$xx+($numcontrol-9);}
						if($numcontrol==$numx){echo"<a onClick='saltocol(\"$numx\")'; style='color:#24D915;cursor:pointer;'> $numx </a>";}
						else {echo"<a onClick='saltocol(\"$numx\")'; style='color:#000000;cursor:pointer;'> $numx </a>";}
					}
					echo "		&nbsp;&nbsp;<a>$imagenforward</a>
									&nbsp;<a>$imagensforward</a>
								</td>
							</tr>
						</table>";
				?>
			</div>
			<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop'];?>" />
		</form>
	</body>
</html>
