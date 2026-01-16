<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	$linkbd=conectar_v7();	
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]); 
	header("Cache-control: private"); 
	date_default_timezone_set("America/Bogota");
	session_start();
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<?php require 'head.php';?>
		<title>:: IDEAL 10 - Informes</title>
		<script>

			function csv()
			{
				document.form2.action="info-reportecontratacion_f26_csv.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
				document.form2.action="";
				document.form2.target="";
			}
			function despliegamodalm(_valor,_tip,mensa,pregunta)
			{
				switch(_tip)
				{
					case "1":
						document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
					case "2":
						document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
					case "3":
						document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
					case "4":
						document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;	
				}
			}
			function funcionmensaje()
			{
				document.location.href = "cont-homologacioncuentas.php";
			}

            function generarinf()
            {
                if(document.form2.fechaInicial.value == "" || document.form2.fechaFinal.value == "")
                {
                    alert("Debe seleccionar un rango de fechas");
                    return false;
                }
                else
                {
                    document.form2.oculto.value=2;
                    document.form2.submit();
                }
            }
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("info");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("info");?></tr>
			<tr>
  				<td colspan="3" class="cinta">
					<a class="mgbt"><img src="imagenes/add2.png"/></a>
					<a class="mgbt"><img src="imagenes/guardad.png"/></a>
					<a href="info-contratacion_f26.php" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
                    <a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda"/></a>
					<a onClick="mypop=window.open('info-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"/></a>
                    <a onClick="csv();" class="mgbt"><img src="imagenes/csv.png" title="Cvs"/></a>
				</td>
		 	</tr>
		</table>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"> 
				</IFRAME>
			</div>
		</div>
  		<form name="form2" action="info-contratacion_f26.php"  method="post" >
 			<?php
	  			$vigusu=vigencia_usuarios($_SESSION['cedulausu']);
				if(!$_POST['oculto']){$_POST['oculto']=1;}
				$vact=$vigusu;  
				$sqlr="select *from configbasica where estado='S'";
				$res=mysqli_query($linkbd,$sqlr);
				while($row=mysqli_fetch_row($res))
	 			{
  					$_POST['nitentidad']=$row[0];
  					$_POST['entidad']=$row[1];
					$_POST['codent']=$row[8];
 				}
	 		?> 
			<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto'] ?>">
   		  	<table class="inicio ancho" align="center"> 
				<tr>
					<td class="titulos" width="100%" colspan="5" style="text-align: center;">Reporte para Contraloria F26C</td>
					<td class="boton02" onclick="location.href='acti-principal.php'">Cerrar</td>
				</tr> 
                <tr class="centrartext" style="padding:10px">
                    <td class="tamano01" style="width:15%;">Fecha Inicial:</td>
                    <td style="width:10%;">
                        <input type="text" name="fechaInicial" id="fc_1198971545" value="<?php echo $_POST['fechaInicial'];?>" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" id="fechaInicial" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off">
                    </td>
                    <td class="tamano01" style="width:15%;" >Fecha Final:</td>
                    <td style="width:10%;">
                        <input type="text" name="fechaFinal" id="fc_1198971546" value="<?php echo $_POST['fechaFinal'];?>" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" id="fechaFinal" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" autocomplete="off">
                    </td>

                    <td style="padding-bottom:0px">
                        <em class="botonflecha" onClick="generarinf()">Generar</em>
                    </td>
                </tr>
			</table>
            <?php
                if($_POST['oculto']==2){
                    ?>
                    <div class="subpantallap" style="height:62.2%;width:99.6%; overflow-x:hidden;">
                        <table class='inicio' >
                            <tr>
                                <td colspan='8' class='titulos'>Reporte</td>
                            </tr>
                            <tr class="centrartext">
                                <td class='titulos2' style='width:5%;'>(C) Número De Contrato</td>
                                <td class='titulos2'>(C) Objeto Del Contrato</td>
                                <td class='titulos2' style='width:15%;'>(F) Fecha De Suscripción</td>
                                <td class='titulos2' style='width:15%;'>(D) Valor Del Contrato</td>
                                <td class='titulos2' style='width:20%;'>(C) Modalidad</td>
                                <td class='titulos2' style='width:10%;'>(C) Nit O Cedula Del Contratista</td>
                                <td class='titulos2' style='width:15%;'>(C) Nombre Del Contratista</td>
                                <td class='titulos2' style='width:5%;'>(C) Afectación Presupuestal</td>
                            </tr>
                            <?php
                                /* $_POST['contrato'] = array();
                                $_POST['objeto'] = array();
                                $_POST['fecha_inicio'] = array();
                                $_POST['valor'] = array();
                                $_POST['modalidadFut'] = array();
                                $_POST['tercero'] = array();
                                $_POST['nombreTercero'] = array();
                                $_POST['afectacion'] = array(); */
                                function cambiavf($fechaf)
                                {
                                    $f1=explode("/",$fechaf);
                                    $lafecha=$f1[2]."-".$f1[1]."-".$f1[0];
                                    return $lafecha;
                                }
                                $sql="SELECT DISTINCT contrato, objeto, fecha_inicio, SUM(valor) as valor, tercero, cdp, vigencia FROM ccp_registro_contrato WHERE contrato != '' AND contrato != '0' AND fecha_inicio BETWEEN '".cambiavf($_POST['fechaInicial'])."' AND '".cambiavf($_POST['fechaFinal'])."' GROUP BY contrato, tercero ORDER BY id ASC";
                                $res=mysqli_query($linkbd,$sql);
                                $con =1;
                                $co="zebra1";
                                $co2='zebra2';
                                while($row=mysqli_fetch_assoc($res)){
                                    
                                    $sqlSolicitud = "SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE consecutivo = '".$row['cdp']."' AND vigencia = '".$row['vigencia']."'";
                                    $rowSolicitud = mysqli_fetch_row(mysqli_query($linkbd, $sqlSolicitud));

                                    $sqlPaa = "SELECT id_paa FROM plan_solicitud_cdp WHERE id = '".$rowSolicitud[0]."'";
                                    $rowPaa = mysqli_fetch_row(mysqli_query($linkbd, $sqlPaa));

                                    $sqlPlanCompras = "SELECT modalidad FROM contraplancompras_2025 WHERE codplan = '".$rowPaa[0]."'";
                                    $rowPlanCompras = mysqli_fetch_row(mysqli_query($linkbd, $sqlPlanCompras));

                                    $sqlModalidad = "SELECT nombre FROM plan_modalidad_seleccion WHERE codigo = '".$rowPlanCompras[0]."'";
                                    $rowModalidad = mysqli_fetch_row(mysqli_query($linkbd, $sqlModalidad));

                                    if($rowModalidad[0] == "")
                                    {
                                        $rowModalidad[0] = 'DIRECTA';
                                    }
                                    $modalida = explode(" ", $rowModalidad[0]); 
                                    $modalida = explode("_", $modalida[0]);

                                    $mod = $modalida[0];
                                    if(count($modalida) > 1)
                                    {
                                        $mod = $modalida[1];
                                    }
                                    
                                    $sqlModalidadFut = "SELECT modalidad FROM contramodalidad WHERE modalidad LIKE '%".$mod."%' ";
                                    $rowModalidadFut = mysqli_fetch_row(mysqli_query($linkbd, $sqlModalidadFut));
                                    /* if($rowModalidadFut[0] == "")
                                    {
                                        $sqlModalidadFut = "SELECT modalidad FROM contramodalidad WHERE modalidad LIKE '%".$modalida[0]."%'";
                                        $rowModalidadFut = mysqli_fetch_row(mysqli_query($linkbd, $sqlModalidadFut));
                                    } */

                                    $modalidadFut = $rowModalidadFut[0];

                                    echo"
                                        <input type='hidden' name='contrato[]' value='$row[contrato]'>
                                        <input type='hidden' name='objeto[]' value='$row[objeto]'>
                                        <input type='hidden' name='fecha_inicio[]' value='$row[fecha_inicio]'>
                                        <input type='hidden' name='valor[]' value='".round($row['valor'],2)."'>
                                        <input type='hidden' name='modalidadFut[]' value='$modalidadFut'>
                                        <input type='hidden' name='tercero[]' value='$row[tercero]'>
                                        <input type='hidden' name='nombreTercero[]' value='".buscatercero($row['tercero'])."'>
                                        <input type='hidden' name='afectacion[]' value='SI'>
                                        ";


                                    echo "<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" >
                                        

                                        <td class='centrartext'>$row[contrato]</td>
                                        <td>$row[objeto]</td>
                                        <td class='centrartext'>$row[fecha_inicio]</td>
                                        <td class='centrartext'>".round($row['valor'],2)."</td>
                                        <td>$modalidadFut</td>
                                        <td>$row[tercero]</td>
                                        <td>".buscatercero($row['tercero'])."</td>
                                        <td>SI</td>
                                    </tr>";	
                        
                                    $con+=1;
                                    $aux=$co;
                                    $co=$co2;
                                    $co2=$aux;
                                    $sumavalor+=$row['valor'];
                                }		
                                echo "<tr class='$co' style='text-align:right;'><td colspan='5'><b>TOTALES: </b></td><td>".number_format($sumavalor,2,',','.')."</td></tr>";
                            ?>
                        </table>
                    </div>
                    <?php
                }
            ?>
		</form>
	</body>
</html>
