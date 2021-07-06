<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	require "validaciones.inc";
	session_start();
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Presupuesto</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function guardar()
			{
				if (document.form2.vigencia.value!='' && document.form2.fecha.value!='' && document.form2.solicita.value!='')
				{
					if (confirm("¿Esta seguro que desea guardar los cambios efectuados?"))
					{
						document.form2.oculto.value=2;
						document.form2.submit();
						document.form2.action="";
					}
				}
				else
				{
					alert('Faltan datos para completar el registro');
					document.form2.fecha.focus();
					document.form2.fecha.select();
				}
			}
			
            function despliegamodal2(_valor,v)
			{
                
				document.getElementById("bgventanamodal2").style.visibility=_valor;
				if(_valor=="hidden"){
					document.getElementById('ventana2').src="";                    
				}
				else {
					if(v==1){
						document.getElementById('ventana2').src="ventana-rp.php?";
					}else if(v==2){
						document.getElementById('ventana2').src="tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=solicita";
					}					
				}
			}
            
		</script>
		<?php titlepag();?>
	</head>

	<body >
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("ccpet");?></tr>
			<tr>
				<td colspan="3" class="cinta">
                    <a href='' class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a>
                    <a onClick="guardar();" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>
                    <a href='ccp-buscardestinodecompra.php' class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
                    <a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda"/></a>
                    <a onClick="<?php echo paginasnuevas("ccpet");?>" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"/></a>
                    <a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
                    <a href='' class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"/></a>
                </td>
			</tr>
		</table>

		<form name="form2" method="post" action="">
			<table class="inicio" width="99.6%" >
				<tr>
					<td class="titulos" colspan="11">.: Registro destino de compra </td>
					<td class="cerrar" style='width:7%' href='ccp-principal.php'>Cerrar</td>
				</tr>
				<tr>
					<td class="saludo1" style="width:10%">N&uacute;mero:</td>
					<td style="width:9%"><input type="text" name="numero" size="5" value="" onKeyUp="return tabular(event,this)"  onBlur="validar2()" readonly></td>
					<td class="saludo1">RP:</td> 
                    <td>
                        <input type="text" name="rp" id="rp" onKeyUp="return tabular(event,this)" value="<?php echo $_POST[numrp] ?>" onClick="document.getElementById('rp').focus();document.getElementById('rp').select();" style="width:80%">&nbsp;<a onClick="despliegamodal2('visible', 1);" title="Listado RP"><img src="imagenes/find02.png" style="width:20px;cursor:pointer;"/></a> 
						<input type="hidden" value="0" name="">
                    </td>
                    <td class="saludo1" style="width:2.5cm;">Fecha:</td>
                    <td style="width:15%;">
                        <input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo $_POST[fecha]; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)"  maxlength="10" style="width:80%;"/>&nbsp;<a onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario"/></a>
                        <input type="hidden" name="" value="">
                    </td>
					<td width="130" class="saludo1">Vigencia:</td>
					<td width="50"><input size="4" type="text" name="vigencia" value="" readonly></td>
					<td width="30" class="saludo1">Contrato:</td>
					<td width="60" ><input id="ncontrato" type="text" name="ncontrato" size="6" onKeyUp="return tabular(event,this)"  onKeyPress="javascript:return solonumeros(event)"  value="" readonly></td>
				</tr>
				<tr>
					<td class="saludo1">Numero CDP:</td>
					<td width="298"><input name="numerocdp" type="text" id="numerocdp" onKeyUp="return tabular(event,this)" value="" size="20" readonly></td>
					<td class="saludo1">Tercero:</td>
                    <td>
                        <input type="text" name="tercero" id="tercero" onKeyUp="return tabular(event,this)" value="<?php $_POST[numtercero]?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" style="width:80%">&nbsp;<a onClick="despliegamodal2('visible',2);" title="Listado terceros"><img src="imagenes/find02.png" style="width:20px;cursor:pointer;"/></a> 
                        <input type="hidden" value="0" name="">
                    </td>
                    <td colspan="4">
                        <input type="text" name="ntercero" id="ntercero" value="" style="width:100%" readonly >
                        <input type="hidden" name="vigenciaCDP" id="vigenciaCDP" value="" style="width:100%" readonly >
                    </td>
				</tr>
				<tr>
					<input type="hidden" value="1" name="oculto">
					<td class="saludo1">Solicita:</td>
					<td colspan="3"><input name="solicita" type="text" id="solicita" onKeyUp="return tabular(event,this)" value="" size="75" readonly></td>
					<td class="saludo1">Objeto:</td>
					<td colspan='5'><input name="objeto" type="text" id="objeto" onKeyUp="return tabular(event,this)" value="" size="90" readonly> </td>
				</tr>
				<tr>
					<td class="saludo1">Valor RP:</td>
					<td><input name="valorrp" type="text" value="" readonly></td>
					<td class="saludo1">Saldo:</td>
					<td><input name="saldo" type="text" value="" size="30" readonly></td>
                    <td width="25" class="saludo1">Estado</td>
					<td style = 'width:10%' ><input name="estadoc" type="text" id="estadoc" value="" readonly <?php echo $color; ?>/>&nbsp;</td>
                    <td class="saludo1">Tipo movimiento:</td>
                    <td><input name="tipo_mov" type="text" value="201" readonly></td>
				</tr>
			</table>

			<div class="subpantalla" style="height:55.5%; width:99.6%; overflow-x:hidden;">
				<table class="inicio" width="99%">
					<tr><td class="titulos" colspan="10">.: Detalle destino de comprar</td></tr>
					<tr>
                        <td class="titulos2"><center>Vigencia del Gasto</center></td>
						<td class="titulos2" style='width:10%'><center>Cuenta</center></td>
						<td class="titulos2"><center>Nombre Cuenta</center></td>
						<td class="titulos2"><center>Fuente</center></td>
						<td class="titulos2"><center>Producto/Servicio</center></td>
						<td class="titulos2"><center>Indicador Producto</center></td>
						<td class="titulos2"><center>Pol&iacute;tica P&uacute;plica</center></td>
                        <td class="titulos2"><center>Medio de Pago</center></td>
						<td class="titulos2" style='width:10%'><center>Valor</center></td>
                        <td class="titulos2" style='width:10%'><center>Destino de compra</center></td>
					</tr>

					<?php
		 				echo "
						<input type='hidden' name='cuentagas' id='cuentagas'  value='$_POST[cuentagas]'/>
						<input type='hidden' name='cuentagas2' id='cuentagas2' value='$_POST[cuentagas2]'/>
						<input type='hidden'  name='letras' id='letras' value='$_POST[letras]'/>
						<tr class='$co' style='text-align:right;'>
							<td colspan='8'>Total:</td>
							<td>$ ".number_format($_POST[cuentagas],2,$_SESSION["spdecimal"],$_SESSION["spmillares"])."</td>
						</tr>
						<tr>
							<td class='saludo1'>Son:</td>
							<td class='saludo1' colspan= '9'>$_POST[letras]</td>
						</tr>";
		            ?>
		        </table>
            </div>
            <?php
                if($_POST[oculto]=='2'){
                    ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
                    $fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
                    //************** modificacion del ccppuesto **************
                    $sqlr="UPDATE ccpetrp set fecha='$fechaf', contrato='$_POST[ncontrato]' where  vigencia='$vigusu' and consvigencia='$_POST[idcomp]' and tipo_mov='201' ";
                    
                    if (!mysqli_query($linkbd,$sqlr)){
                        echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de errores de la clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici&oacute;n: <br><font color=red><b>$sqlr</b></font></p>";
                        echo "Ocurri&oacute; el siguiente problema:<br>";
                        echo "<pre>";
                        echo "</pre></center></td></tr></table>";
                    }else{
                        echo "<table class='inicio'><tr><td class='saludo1'>Se ha modificado con &eacute;xito <img src='imagenes\confirm.png'></center></tr></table>";
                    }

                    $sqexis = "SELECT * FROM pptorp_almacen WHERE id_rp='$_POST[idcomp]' AND vigencia='$_POST[vigencia]'";
                    $resexis = mysqli_query($linkbd,$sqexis);
                    $rowexis = mysqli_fetch_row($resexis);
                    if($rowexis[0]!=''){
                        //	echo "hola".$_POST[destcompra];
                        $sqlupdate = "UPDATE pptorp_almacen SET destino='$_POST[destcompra]' WHERE id_rp='$_POST[idcomp]' AND vigencia='$_POST[vigencia]'";
                        if (!mysqli_query($linkbd,$sqlupdate)){
                            echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de errores de la clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici&oacute;n: <br><font color=red><b>$sqlupdate</b></font></p>";
                            echo "Ocurri&oacute; el siguiente problema:<br>";
                            echo "<pre>";
                            echo "</pre></center></td></tr></table>";
                        }
                    }else{
                        $sqlrinsert = "insert into pptorp_almacen (id_rp,destino,vigencia) values ('$_POST[idcomp]','".$_POST[destcompra]."','$_POST[vigencia]')";
                        if (!mysqli_query($linkbd,$sqlrinsert)){
                            echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de rrrores de la clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici&oacute;n: <br><font color=red><b>$sqlrinsert</b></font></p>";
                            echo "Ocurri&oacute; el siguiente problema:<br>";
                            echo "<pre>";
                            echo "</pre></center></td></tr></table>";
                        }
                    }
                    //********* creacion del cdp ****************
                }//*** if de control de guardado
            ?>
        </form>
        <div id="bgventanamodal2">
            <div id="ventanamodal2">
                <IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
            </div>
        </div>
        <script>
            jQuery(function($){
                var user ="<?php echo $_SESSION[cedulausu]; ?>";
                var bloque='';
                $.post('peticionesjquery/seleccionavigencia.php',{usuario: user},selectresponse);
                

                $('#cambioVigencia').change(function(event) {
                var valor= $('#cambioVigencia').val();
                var user ="<?php echo $_SESSION[cedulausu]; ?>";
                var confirma=confirm('�Realmente desea cambiar la vigencia?');
                if(confirma){
                    var anobloqueo=bloqueo.split("-");
                    var ano=anobloqueo[0];
                    if(valor < ano){
                    if(confirm("Tenga en cuenta va a entrar a un periodo bloqueado. Desea continuar")){
                        $.post('peticionesjquery/cambiovigencia.php',{valor: valor,usuario: user},updateresponse);
                    }else{
                        location.reload();
                    }

                    }else{
                    $.post('peticionesjquery/cambiovigencia.php',{valor: valor,usuario: user},updateresponse);
                    }
                    
                }else{
                    location.reload();
                }
                
                });

                function updateresponse(data){
                json=eval(data);
                if(json[0].respuesta=='2'){
                    alert("Vigencia modificada con exito");
                }else if(json[0].respuesta=='3'){
                    alert("Error al modificar la vigencia");
                }
                location.reload();
                }
                    function selectresponse(data){ 
                    json=eval(data);
                    $('#cambioVigencia').val(json[0].vigencia);
                    bloqueo=json[0].bloqueo;
                    }

            }); 
        </script>
    </body>

</html>
