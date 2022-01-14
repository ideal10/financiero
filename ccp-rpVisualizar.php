<?php
    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	session_start();	
    $linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	/* header("Cache-control: private"); // Arregla IE 6
	header("Content-Type: text/html;charset=iso-8859-1"); */
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<!-- <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/> -->
        <meta charset="utf-8">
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

			function validar(formulario)
			{
				var x = document.getElementById("tipomov").value;
				document.form2.movimiento.value=x;
				document.form2.action="ccp-rpVisualizar.php";
				document.form2.submit();
			}

			function pdf()
			{
				document.form2.action="pdfrpVisualizar.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
				document.form2.action="";
				document.form2.target="";
			}
            /* function pdf()
			{
				document.form2.action="pdfrprecom.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
				document.form2.action="";
				document.form2.target="";
			} */

			function finaliza()
 			{
 				if (confirm("Confirme Guardando el Documento, al completar el Proceso"))
  				{
	  				document.form2.fin.value=1;
	 				document.form2.fin.checked=true; 
				} 
				else 
                {
                    document.form2.fin.value=0;
                }

				document.form2.fin.checked=false; 
			}

			function capturaTecla(e)
			{ 
				var tcl = (document.all)?e.keyCode:e.which;
				if (tcl==115)
				{
					alert(tcl);
					return tabular(e,elemento);
				}
			}

			function adelante()
			{
				if(parseFloat(document.form2.ncomp.value)<parseFloat(document.form2.maximo.value))
 				{
					document.form2.oculto.value=1;
					document.form2.ncomp.value=parseFloat(document.form2.ncomp.value)+1;
					document.form2.idcomp.value=parseFloat(document.form2.idcomp.value)+1;
					document.form2.action="ccp-rpVisualizar.php";
					document.form2.submit();
				}
			}

			function atrasc()
			{
				if(document.form2.ncomp.value>1)
 				{
					document.form2.oculto.value=1;
					document.form2.ncomp.value=document.form2.ncomp.value-1;
					document.form2.idcomp.value=document.form2.idcomp.value-1;
					document.form2.action="ccp-rpVisualizar.php";
					document.form2.submit();
 				}
			}

			function validar2()
			{
				document.form2.oculto.value=1;
				document.form2.ncomp.value=document.form2.idcomp.value;
				document.form2.action="ccp-rpVisualizar.php";
				document.form2.submit();
			}

            function desplegarmodal(_valor, pos){
                document.getElementById("bgventanamodal2").style.visibility=_valor;
                if(_valor=="hidden")
                {
                    document.getElementById('ventana2').src="";
                }
                else 
                {
                    document.getElementById('ventana2').src="fuentesCuipo-ventana.php?pos="+pos;
                }
            }

            function despliegamodal2(_valor, ventana, pos){

                document.getElementById("bgventanamodal2").style.visibility=_valor;
                
                if(_valor=="hidden" && ventana == "")
                {
                    document.getElementById('ventana2').src = "";
                }
                else if(ventana == 1){
                    document.getElementById('ventana2').src = "ccp-proyectos.php";
                }
                else if(ventana == 2){
                    document.getElementById('ventana2').src = "vigenciaGasto-ventana.php?pos="+pos;
                }
                else if(ventana == 3){
                    document.getElementById('ventana2').src = "politicaP-ventana.php?pos="+pos;
                }
            }
		</script>
        
		<?php titlepag();?>

    </head>

    <body >
        <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>

        <table>
            <tr>
                <script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?>
            </tr>

            <tr>
                <?php menu_desplegable("ccpet");?>
            </tr>

        	<tr>
          		<td colspan="3" class="cinta">
                    <img src="imagenes/add.png" title="Nuevo" onClick="location.href='ccp-rpbasico.php '" class="mgbt"/>
                    <img src="imagenes/guarda.png" href="#" title="Guardar" onClick="guardar()" class="mgbt1"/>
                    <img src="imagenes/busca.png" title="Buscar" onClick="location.href='#'" class="mgbt"/>
                    <img src="imagenes/nv.png" title="Nueva Ventana" onClick="<?php echo paginasnuevas("ccpet");?>" class="mgbt"/>
                    <img src="imagenes/print.png" title="Imprimir" onClick="pdf()" class="mgbt">
                    <img src="imagenes/iratras.png" title="Atr&aacute;s"  onClick="location.href='ccp-buscarrp.php'" class="mgbt">
                </td>
        	</tr>
		</table>

  		<?php
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);

            if($_GET['vig'] != ''){
                $vigusu = $_GET['vig'];
            }

  			//***************PARTE PARA INSERTAR Y ACTUALIZAR LA INFORMACION
			$oculto=$_POST['oculto'];
			
			$codMovimiento='201';
			if(isset($_POST['movimiento']))
			{
		 		if(!empty($_POST['movimiento']))
                {
                    $codMovimiento=$_POST['movimiento'];
                }
			}
			if(!$_POST['oculto'] || $_POST['oculto'] == '1')
			{	
				$_POST['vigencia']=$vigusu;

                if($_GET['is'])
                {
                    $_POST['ncomp']=$_GET['is'];
				    $_POST['idcomp']=$_GET['is'];
                }

				$sqlr = "SELECT consvigencia FROM  ccpetrp WHERE vigencia = '$vigusu' AND tipo_mov='$codMovimiento' ORDER BY consvigencia DESC";
				$res = mysqli_query($linkbd,$sqlr);
				$r = mysqli_fetch_row($res);

	 			$_POST['maximo']=$r[0];
                $_POST['solicita']="";
                $_POST['objeto']="";
                $_POST['estadoc']="";

                $sqlr = "SELECT DISTINCT * FROM ccpetrp WHERE ccpetrp.vigencia = '$vigusu' AND ccpetrp.consvigencia = $_POST[ncomp] AND ccpetrp.tipo_mov = '$codMovimiento' ";
                //echo $sqlr;
                $res = mysqli_query($linkbd,$sqlr); 
                $_POST['agregadet']='';
                $cont=0;

                while ($row = mysqli_fetch_row($res)) 
                {		
                    $_POST['vigencia'] = $row[0];
                    $_POST['estado'] = $row[3];
                    $_POST['ncontrato'] = $row[8];
                    $_POST['numerocdp'] = $row[2];
                    $_POST['valorrp'] = $row[6];
                    $_POST['saldo'] = $row[7];
                    
                    $_POST['tercero'] = $row[5];
                    $_POST['ntercero'] = buscatercero($row[5]);
                    //$_POST['objeto'] = $row[11];


                    $sqlrCdp = "SELECT fecha, solicita FROM ccpetcdp WHERE vigencia = '$row[0]' AND consvigencia = '$row[2]' AND tipo_mov = '$codMovimiento'";
                    $resCdp = mysqli_query($linkbd, $sqlrCdp);
                    $rowCdp = mysqli_fetch_row($resCdp);

                    $_POST['fechacdp'] = $rowCdp[0];
                    $_POST['solicita'] = $rowCdp[1];

                    switch($row[3])
                    {
                        case 'S':	
                            $_POST['estadoc'] = 'ACTIVO';
                            $color=" style='background-color:#0CD02A ;color:#fff'";    
                            break;
                        case 'C':	
                            $_POST['estadoc'] = 'COMPLETO'; 	 				
                            $color=" style='background-color:#00CCFF ; color:#fff'"; 
                            break;
                        case 'N':	
                            $_POST['estadoc'] = 'ANULADO'; 
                            $color=" style='background-color:#aa0000 ; color:#fff'";
                            break;
                        case 'R':	
                            $_POST['estadoc'] = 'REVERSADO'; 
                            $color=" style='background-color:#aa0000 ; color:#fff'";
                            break;
                    }

                    $p1=substr($row[4],0,4);
                    $p2=substr($row[4],5,2);
                    $p3=substr($row[4],8,2);

                    $_POST['fecha'] = $row[4];	
                    ereg( "([0-9]{2,4})-([0-9]{1,2})-([0-9]{1,2})", $_POST['fecha'],$fecha);
                    $_POST['fecha']=$fecha[3]."/".$fecha[2]."/".$fecha[1];			
                    /* $_POST['solicita']=$row[6]; */
                    $_POST['objeto']=iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"]."//TRANSLIT",$row[11]);
                    $_POST['numero']=$row[1];
                }

                $_POST['dtipoGasto'] = array(); 		 
                $_POST['dsecPresupuestal'] = array();
                $_POST['dmedioPago'] = array();
                $_POST['dvigGasto'] = array();
                $_POST['dcuenta'] = array();
                $_POST['dprogramatico'] = array(); 
                $_POST['dfuente'] = array();
                $_POST['dproductoservicio'] = array();
                $_POST['ddivipola'] = array();
                $_POST['dchip'] = array();
                $_POST['dbpim'] = array();
                $_POST['dvalor'] = array();

                $sqlr = "SELECT DISTINCT * FROM ccpetrp_detalle WHERE ccpetrp_detalle.consvigencia = $_POST[ncomp] AND ccpetrp_detalle.vigencia='".$vigusu."' AND ccpetrp_detalle.tipo_mov = '$codMovimiento' ORDER BY CUENTA ";
                $res = mysqli_query($linkbd,$sqlr);
                $_POST['agregadet']='';
                $cont=0;

                while ($row=mysqli_fetch_assoc($res)) 
                {	
                    $_POST['dtipoGasto'][$cont] = $row['tipo_gasto'];

                    $sqlSeccionPresupuestal = "SELECT nombre FROM pptoseccion_presupuestal WHERE id_seccion_presupuestal = '$row[seccion_presupuestal]'";
                    $resSeccionPresupuestal = mysqli_query($linkbd,$sqlSeccionPresupuestal);
                    $rowSeccionPresupuestal = mysqli_fetch_row($resSeccionPresupuestal);

                    $_POST['dsecPresupuestal'][$cont] = $row['seccion_presupuestal']. ' - ' .$rowSeccionPresupuestal[0];
                    $_POST['dmedioPago'][$cont] = $row['medio_pago'];

                    $sqlVigencia = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = '$row[codigo_vigenciag]'";
                    $resVigencia = mysqli_query($linkbd,$sqlVigencia);
                    $rowVigencia = mysqli_fetch_row($resVigencia);

                    $_POST['dvigGasto'][$cont] = $row['codigo_vigenciag']. ' - ' .$rowVigencia[0];

                    $sqlCuenta = "SELECT nombre FROM cuentasccpet WHERE codigo = '$row[cuenta]'";
                    $resCuenta = mysqli_query($linkbd,$sqlCuenta);
                    $rowCuenta = mysqli_fetch_row($resCuenta);

                    $_POST['dcuenta'][$cont] = $row['cuenta']. ' - ' .$rowCuenta[0];

                    $_POST['dbpim'][$cont] = $row['bpim'];

                    
                    $_POST['dprogramatico'][$cont] = $row['indicador_producto'];
                    $_POST['dproductoservicio'][$cont] = $row['productoservicio'];
                    $_POST['ddivipola'][$cont] = $row['divipola'];
                    $_POST['dchip'][$cont] = $row['chip'];
                    
                    $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$row[fuente]'";
                    $resFuente = mysqli_query($linkbd,$sqlFuente);
                    $rowFuente = mysqli_fetch_row($resFuente);

                    $_POST['dfuente'][$cont] = $row['fuente']. ' - ' .$rowFuente[0];
                    $_POST['dvalor'][$cont] = $row['valor'];

                    $cont++;
                }
			}                                  
			
		?>

 		<form name="form2" method="post" action="">
    		<table class="inicio" align="center" width="80%" >
				<tr >
					<td class="titulos" colspan="10">.: Certificado de Registro Presupuestal </td>
					<td class="cerrar" style='width:7%' onClick="location.href='ccp-principal.php'">Cerrar</td>
				</tr>

                <tr>
					<td class="saludo1" style="width:19%">N&uacute;mero:</td>
					<input type="hidden" name="ncomp" value="<?php echo $_POST['ncomp']?>"/>
					<input type="hidden" value="a" name="atras" ><input type="hidden" value="s" name="siguiente"/>
					<input type="hidden" value="<?php echo $_POST['maximo']?>" name="maximo"/>
					<input type="hidden" name="numero" id="numero" value="<?php echo $_POST['numero'] ?>"/>
					<td style="width:9%"><img src="imagenes/back.png" title="Anterior" onClick="atrasc()" class="icobut"/>&nbsp;<input type="text" name="idcomp" size="5" value="<?php echo $_POST['idcomp']?>" onKeyUp="return tabular(event,this)"  onBlur="validar2()"/>&nbsp;<img src="imagenes/next.png" title="Siguiente" onClick="adelante()" class="icobut"/></td>
					<td  class="saludo1">Fecha:</td>
					<td><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="30" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)"  maxlength="10" readonly/>&nbsp;</td>
					<td width="130" class="saludo1">Vigencia:</td>
					<td width="50"><input size="4" type="text" name="vigencia" value="<?php echo $_POST['vigencia'] ?>" readonly></td>
					<td width="30" class="saludo1">Contrato:</td>
					<td width="60" ><input id="ncontrato" type="text" name="ncontrato" size="6" onKeyUp="return tabular(event,this)"  onKeyPress="javascript:return solonumeros(event)"  value="<?php echo $_POST['ncontrato']?>" ></td><td width="25" class="saludo1">Estado</td>
					<td style = 'width:10%' >
						<input name="estadoc" type="text" id="estadoc" value="<?php echo $_POST['estadoc'] ?>" readonly  <?php echo $color; ?>/>&nbsp;
                        <select name="tipomov" id="tipomov" onKeyUp="return tabular(event,this)" onChange="validar()" style="float:right">
					
                            <?php
                                $codMovimiento='201';
                                if(isset($_POST['movimiento']))
                                {
                                    if(!empty($_POST['movimiento'])){$codMovimiento=$_POST['movimiento'];}
                                }

                                $sql="SELECT tipo_mov FROM ccpetrp where consvigencia=$_POST[ncomp] AND vigencia='$vigusu' ORDER BY tipo_mov";
                                $resultMov=mysqli_query($linkbd,$sql);
                                $movimientos=Array();
                                $movimientos["201"]["nombre"]="201-Documento de Creacion";
                                $movimientos["201"]["estado"]="";
                                $movimientos["401"]["nombre"]="401-Reversion Total";
                                $movimientos["401"]["estado"]="";
                                $movimientos["402"]["nombre"]="402-Reversion Parcial";
                                $movimientos["402"]["estado"]="";

                                while($row = mysqli_fetch_row($resultMov))
                                {
                                    $mov=$movimientos[$row[0]]["nombre"];
                                    $movimientos[$codMovimiento]["estado"]="selected";
                                    $state=$movimientos[$row[0]]["estado"];
                                    echo "<option value='$row[0]' $state>$mov</option>";
                                }
                                $movimientos[$codMovimiento]["estado"]="";
                                echo "<input type='hidden' id='movimiento' name='movimiento' value='$_POST[movimiento]' />";
                            ?>        
					    </select>
                    </td>
				</tr>
				<tr>
					<td class="saludo1">Numero CDP:</td>
					<td width="298"><input name="numerocdp" type="text" id="numerocdp" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['numerocdp']?>" size="20" readonly></td>
					<td width="79" class="saludo1">Fecha CDP:</td>
					<td ><input name="fechacdp" type="text" id="fc_1198971546" title="DD/MM/YYYY" size="30" value="<?php echo $_POST['fechacdp']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)"  maxlength="10" readonly></td>
					<td class="saludo1">Tercero:</td>
					<td  colspan="5"><input id="tercero" type="text" name="tercero" size="12" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero']?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" readonly>&nbsp;&nbsp;<input name="ntercero" type="text" value="<?php echo $_POST['ntercero']?>" size="68" readonly></td>
					<input type="hidden" value="0" name="bt">
				</tr>
				<tr>
					<input type="hidden" value="1" name="oculto">
					<td class="saludo1">Solicita:</td>
					<td colspan="3"><input name="solicita" type="text" id="solicita" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['solicita']?>" size="75" readonly></td>
					<td class="saludo1">Objeto:</td>
					<td colspan='5'><input name="objeto" type="text" id="objeto" onKeyUp="return tabular(event,this)" value="<?php echo htmlspecialchars(strtoupper($_POST['objeto']))?>" size="90" readonly> </td>
				</tr>
				

			</table>

			<?php
                if(!$_POST['oculto'])
                {
                    echo "<script>document.form2.fecha.focus();</script>";
                }
                //**** busca cuenta
                if($_POST['bc']!='')
                {
                    $nresul = buscacuentaccpetgastos($_POST['cuenta']);
                    if($nresul!='')
                    {
                        $_POST['ncuenta']=$nresul;
                        echo"
                        <script>
                            document.getElementById('valor').focus();
                            document.getElementById('valor').select();
                        </script>";
                    }
                    else
                    {
                        $_POST['ncuenta']="";
                        echo " <script>alert('Cuenta Incorrecta');document.form2.cuenta.focus();</script>";
                    }
                }
            ?>

            <!-- TABLA CDP -->
            <div class="subpantalla" style="height:57%; width:99.6%; overflow-x:hidden;">
                <table class="inicio" width="99%">
                    <tr> 
                        <td class="titulos" colspan="12">Detalle RP</td>
                    </tr>

                    <tr style="text-align: center;">
                        <td class="titulos2">Tipo de Gasto</td>
                        <td class="titulos2">Sec. Presupuestal</td>
                        <td class="titulos2">Medio de Pago</td>
                        <td class="titulos2">Vig. de Gasto</td>
                        <td class="titulos2">Proyecto</td>
                        <td class="titulos2">Program&aacute;tico</td>
                        <td class="titulos2">Cuenta</td>
                        <td class="titulos2">Fuente</td>
                        <td class="titulos2">CPC</td>
                        <td class="titulos2">Divipola</td>
                        <td class="titulos2">CHIP</td>
                        <td class="titulos2">Valor</td>
                    </tr>

                    <?php 
                        $iter1='saludo1a';
                        $iter2='saludo2';
                        for ($x=0;$x<count($_POST['dcuenta']);$x++)
                        {
                            echo "
                            <input type='hidden' name='dtipoGasto[]' value='".$_POST['dtipoGasto'][$x]."'/>
                            <input type='hidden' name='dsecPresupuestal[]' value='".$_POST['dsecPresupuestal'][$x]."'/>
                            <input type='hidden' name='dmedioPago[]' value='".$_POST['dmedioPago'][$x]."'/>
                            <input type='hidden' name='dvigGasto[]' value='".$_POST['dvigGasto'][$x]."'/>
                            <input type='hidden' name='dbpim[]' value='".$_POST['dbpim'][$x]."'/>
                            <input type='hidden' name='dprogramatico[]' value='".$_POST['dprogramatico'][$x]."'/>
                            <input type='hidden' name='dcuenta[]' value='".$_POST['dcuenta'][$x]."'/>
                            <input type='hidden' name='dfuente[]' value='".$_POST['dfuente'][$x]."'/>
                            <input type='hidden' name='dproductoservicio[]' value='".$_POST['dproductoservicio'][$x]."'/>
                            <input type='hidden' name='ddivipola[]' value='".$_POST['ddivipola'][$x]."'/>
                            <input type='hidden' name='dchip[]' value='".$_POST['dchip'][$x]."'/>
                            <input type='hidden' name='dvalor[]' value='".$_POST['dvalor'][$x]."'/>

                            <tr style='text-align:center;' class=$iter1>
                                <td style='width:10%;>1</td>
                                <td style='width:10%;> ".$_POST['dtipoGasto'][$x]."</td>
                                <td style='width:15%;'>".$_POST['dsecPresupuestal'][$x]."</td>
                                <td style='width:5%;'>".$_POST['dmedioPago'][$x]."</td>
                                <td style='width:5%;'>".$_POST['dvigGasto'][$x]."</td>
                                <td style='width:5%;'>".$_POST['dbpim'][$x]."</td>
                                <td style='width:5%;'>".$_POST['dprogramatico'][$x]."</td>
                                <td style='width:20%;'>".$_POST['dcuenta'][$x]."</td>
                                <td style='width:10%;'>".$_POST['dfuente'][$x]."</td>
								<td style='width:20%;'>".$_POST['dproductoservicio'][$x]."</td>
								<td style='width:20%;'>".$_POST['ddivipola'][$x]."</td>
								<td style='width:20%;'>".$_POST['dchip'][$x]."</td>
                                <td style='width:10%;text-align:right;'>".number_format($_POST['dvalor'][$x],2,$_SESSION["spdecimal"],$_SESSION["spmillares"])."</td>
                            </tr>";

                            $gas=$_POST['dvalor'][$x];
                            $aux=$iter1;
                            $iter1=$iter2;
                            $iter2=$aux;
                            $gas=$gas;
                            $cuentagas=$cuentagas+$gas;
                            $_POST['cuentagas2']=$cuentagas;
                            $total=number_format($total,2,$_SESSION["spdecimal"],"");
                            $_POST['cuentagas']=number_format($cuentagas,2,$_SESSION["spdecimal"],$_SESSION["spmillares"]);
                            $resultado = convertir($_POST['cuentagas2']);
                            $_POST['letras']=$resultado." Pesos";
                        }

                        echo "
                        <input type='hidden' name='cuentagas' id='cuentagas' value='$_POST[cuentagas]'/>
                        <input type='hidden' name='cuentagas2' id='cuentagas2' value='$_POST[cuentagas2]'/>
                        <input type='hidden' name='letras' id='letras' value='$_POST[letras]'/>
                        <tr class=$iter1>
                            <td colspan='11' style='text-align:right;'>Total:</td>
                            <td style='text-align:right;'>$_POST[cuentagas]</td>
                        </tr>
                        <tr>
                            <td class='saludo1'>Son:</td>
                            <td class='saludo1' colspan= '11'>$resultado</td>
                        </tr>";

                        if($_POST['oculto']=='2')
                        {
                           
                        }
                    ?>

                </table>
            </div>
            <div id="bgventanamodal2">
                <div id="ventanamodal2">
                    <IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"> 
                    </IFRAME>
                </div>
                
       	</div>
    	</form>
        <?php
                    
                ?>
	</body>

	<script>
 		jQuery(function($){
  		var user ="<?php echo $_SESSION['cedulausu']; ?>";
  		var bloque='';
  		$.post('peticionesjquery/seleccionavigencia.php',{usuario: user},selectresponse);
		$('#cambioVigencia').change(function(event) {
   		var valor= $('#cambioVigencia').val();
   		var user ="<?php echo $_SESSION['cedulausu']; ?>";
   		var confirma=confirm('�Realmente desea cambiar la vigencia?');
   		if(confirma)
		{
			var anobloqueo=bloqueo.split("-");
			var ano=anobloqueo[0];
			if(valor < ano)
			{
				if(confirm("Tenga en cuenta va a entrar a un periodo bloqueado. Desea continuar"))
				{$.post('peticionesjquery/cambiovigencia.php',{valor: valor,usuario: user},updateresponse); }
				else{location.reload(); }
			}
			else{ $.post('peticionesjquery/cambiovigencia.php',{valor: valor,usuario: user},updateresponse);}
  		}
		else{location.reload();}
 		});
		function updateresponse(data)
		{
  			json=eval(data);
  			if(json[0].respuesta=='2'){alert("Vigencia modificada con exito"); }
  			else if(json[0].respuesta=='3'){lert("Error al modificar la vigencia"); }
 			location.reload();
 		}
		function selectresponse(data)
		{ 
			json=eval(data);
  			$('#cambioVigencia').val(json[0].vigencia);
  			bloqueo=json[0].bloqueo;
 		}
 		}); 
	</script>
</html>
