<?php
	require "comun.inc";
  	require "funciones.inc";
  	require "conversor.php";
  	session_start();
  	$linkbd=conectar_v7();	
	titlepag();
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	header("Cache-control: private"); // Arregla IE 6
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	  	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	  	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	  	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
      	<script type="text/javascript" src="css/programas.js"></script>
        <script type="text/javascript" src="css/calendario.js"></script>
		<script>
	  		function validar() {

				document.form2.submit();
			}

	  		function guardar()
	  		{
	   			if(document.form2.fecha.value!='' && document.form2.modorec.value!='' ) {
					
					despliegamodalm('visible','4','Esta Seguro de Guardar','1');
				}
		   		else {

			  		despliegamodalm('visible','2','Faltan datos para completar el registro');
			 		document.form2.fecha.focus();
			 		document.form2.fecha.select();
		   		}
	  		}
	  	
			function despliegamodalm(_valor,_tip,mensa,pregunta,variable) {

				document.getElementById("bgventanamodalm").style.visibility=_valor;
				
				if(_valor=="hidden") {

					document.getElementById('ventanam').src="";
				}
				else {

					switch(_tip) {

						case "1":	
							document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;
						break;

						case "2":	
							document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;
						break;

						case "3":	
							document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;
						break;
						
						case "4":	
							document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;
						break;	

						case "5":	
							document.getElementById('ventanam').src="ventana-elimina1.php?titulos="+mensa+"&idresp="+pregunta+"&variable="+variable;
						break;	
					}
				}
			}

			function respuestaconsulta(pregunta, variable) {
				
				switch(pregunta) {

					case "1":	
						document.getElementById('oculto').value="2";
						document.form2.submit();
					break;

					case "2":
						document.form2.elimina.value=variable;
						vvend=document.getElementById('elimina');
						vvend.value=variable;
						document.form2.submit();
					break;
				}
			}

			function funcionmensaje() {

				document.location.href = "teso-verIngresosBienesServicios.php?idrecibo="+document.getElementById('idcomp').value+"&scrtop=0&totreg=1&altura=461&numpag=1&limreg=10&filtro=";
			}

		  	function pdf() {

				document.form2.action="teso-pdfsinrecaja.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
				document.form2.action="";
				document.form2.target="";
		  	}

		  	function despliegamodal2(_valor) {

				document.getElementById("bgventanamodal2").style.visibility=_valor;
				
				if(_valor=="hidden") {
					document.getElementById('ventana2').src="";
				}
				else {
					document.getElementById('ventana2').src="cuentasbancarias-ventana02.php?tipoc=D&obj01=banco&obj02=nbanco&obj03=&obj04=cb&obj05=ter";
				}
			}

            function agregardetalled(){
				if(document.form2.retencion.value!="" &&  document.form2.vporcentaje.value!=""  ){ 
					document.form2.agregadetdes.value=1;
					document.form2.calculaRetencion.value = 1;
					document.form2.submit();
				}else {
					alert("Falta informacion para poder Agregar");
				}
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
					<a onClick="location.href='teso-ingresoBienesServicios.php'" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a>
					<a onClick="guardar()" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>
					<a class="mgbt" onClick="location.href='teso-buscarIngresosBienesServicios.php'"><img src="imagenes/busca.png" title="Buscar" /></a>
					<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a class="mgbt" onClick="mypop=window.open('teso-principal.php','',''); mypop.focus();"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
					<a class="mgbt" <?php if($_POST['oculto']==2) { ?>onClick="pdf()" <?php } ?>><img src="imagenes/print.png" alt="inprimir" /></a>
				</td>
            </tr>		  
  		</table>
        <div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"> 
				</IFRAME>
			</div>
		</div>
		<form name="form2" method="post" action=""> 
			<?php
				//$vigencia=date(Y);
				$vigusu=vigencia_usuarios($_SESSION['cedulausu']);
				$vigencia=$vigusu;
				
				$sqlr="select cuentacaja from tesoparametros";
				$res=mysqli_query($linkbd,$sqlr);
				while ($row =mysqli_fetch_row($res)) 
				{
					$_POST['cuentacaja']=$row[0];
				}
	
				if(!$_POST['oculto'])
				{
					$check1="checked";
					$fec=date("d/m/Y");
					$_POST['vigencia']=$vigencia;
					$sqlr="SELECT cuentacaja FROM tesoparametros";
					$res=mysqli_query($linkbd,$sqlr);
					while ($row =mysqli_fetch_row($res)){$_POST['cuentacaja']=$row[0];}
					$sqlr="select valor_inicial,valor_final, tipo from dominios where nombre_dominio='COBRO_RECIBOS' AND descripcion_valor='$vigusu' and  tipo='S'";
					$res=mysqli_query($linkbd,$sqlr);
					while ($row =mysqli_fetch_row($res)) 
					{
						$_POST['cobrorecibo']=$row[0];
						$_POST['vcobrorecibo']=$row[1];
						$_POST['tcobrorecibo']=$row[2];	 
					}
					$sqlr="select max(id_recibos) from tesosinreciboscaja ";
					$res=mysqli_query($linkbd,$sqlr);
					$consec=0;
					while($r=mysqli_fetch_row($res)){$consec=$r[0];}
					$consec+=1;
					$_POST['idcomp']=$consec;	
			 		$fec=date("d/m/Y");
					$_POST['fecha']=$fec; 		 		  			 
					$_POST['valor']=0;		 
				}
				switch($_POST['tabgroup1'])
				{
					case 1:	$check1='checked';break;
					case 2:	$check2='checked';break;
					case 3:	$check3='checked';
				}
			?>
  			<input name="encontro" type="hidden" value="<?php echo $_POST['encontro']?>"/>
   			<input name="cobrorecibo" type="hidden" value="<?php echo $_POST['cobrorecibo']?>"/>
   			<input name="vcobrorecibo" type="hidden" value="<?php echo $_POST['vcobrorecibo']?>"/>
   			<input name="tcobrorecibo" type="hidden" value="<?php echo $_POST['tcobrorecibo']?>"/> 
   			<input name="codcatastral" type="hidden" value="<?php echo $_POST['codcatastral']?>"/>
   			<?php 
   				if($_POST['oculto'])
   				{
	  				switch($_POST['tiporec']) 
	  				{
						case 1:
		  					$sqlr="select *from tesoliquidapredial where tesoliquidapredial.idpredial=$_POST[idrecaudo] and estado ='S' and 1=$_POST[tiporec]";
		   					$_POST['encontro']="";
		   					$res=mysqli_query($linkbd,$sqlr);
		   					while ($row =mysqli_fetch_row($res)) 
						   	{
								$_POST['codcatastral']=$row[1];		
								$_POST['concepto']=$row[17].' Cod Catastral No '.$row[1];	
								$_POST['valorecaudo']=$row[8];		
								$_POST['totalc']=$row[8];	
								$_POST['tercero']=$row[4];	
								$_POST['ntercero']=buscatercero($row[4]);
							 	if ($_POST['ntercero']=='')
							  	{
									$sqlr2="select *from tesopredios where cedulacatastral='".$row[1]."' ";
									$resc=mysqli_query($linkbd,$sqlr2);
									$rowc =mysqli_fetch_row($resc);
									$_POST['ntercero']=$rowc[6];
							  	}	
							  	$_POST['encontro']=1;
						   	}
							break;
						case 2:
		   					$sqlr="select *from tesoindustria where tesoindustria.id_industria=$_POST[idrecaudo] and estado ='S' and 2=$_POST[tiporec]";
		  					$_POST['encontro']="";
		   					$res=mysqli_query($linkbd,$sqlr);
		   					while ($row =mysqli_fetch_row($res)) 
		   					{
			 					$_POST['concepto']="Liquidacion Industria y Comercio avisos y tableros - ".$row[3];	
								$_POST['valorecaudo']=$row[6];		
								$_POST['totalc']=$row[6];	
								$_POST['tercero']=$row[5];	
								$_POST['ntercero']=buscatercero($row[5]);	
								$_POST['encontro']=1;
								$_POST['cuotas']=$row[9]+1;
								$_POST['tcuotas']=$row[8];
		  					}
							break;
						case 3:
		   					$sqlr="select *from tesosinrecaudos where tesosinrecaudos.id_recaudo=$_POST[idrecaudo] and estado ='S' and 3=$_POST[tiporec]";
		   					$_POST['encontro']="";
		   					$res=mysqli_query($linkbd,$sqlr);
		   					while ($row =mysqli_fetch_row($res)) 
		   					{
								$_POST['concepto']=$row[6];	
							 	$_POST['valorecaudo']=$row[5];		
							 	$_POST['totalc']=$row[5];	
							 	$_POST['tercero']=$row[4];	
							 	$_POST['ntercero']=buscatercero($row[4]);	
							 	$_POST['encontro']=1;
		   					}
							break;	
	  				}
   				}
   			?>
            <div class="tabs" style="height:75%; width:99.7%">
				<div class="tab" >
					<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1;?> >
					<label id="clabel" for="tab-1">Orden de pago</label>
					<div class="content" style="overflow:hidden;">
                            <table class="inicio" align="center" >
                                <tr>
                                    <td class="titulos" colspan="2">Ingresos Bienes y Servicios</td>
                                    <td class="cerrar" style="width:10%;"><a onClick="location.href='teso-principal.php'">&nbsp;Cerrar</a></td>
                                </tr>
                                <tr>
                                    <td style="width:80%;">
                                        <table>
                                            <tr>
                                                <td style="width:2.5cm" class="saludo1" >No Recibo:</td>
                                                <td style="width:15%">
                                                    <input name="cuentacaja" type="hidden" value="<?php echo $_POST['cuentacaja']?>"/>
                                                    <input name="idcomp" id="idcomp" type="text" size="5" value="<?php echo $_POST['idcomp']?>" onKeyUp="return tabular(event,this) " readonly/>
                                                </td>
                                                <td style="width:2.5cm" class="saludo1">Fecha:</td>
                                                <td style="width:15%">
                                                    <input name="fecha" type="text" value="<?php echo $_POST['fecha']?>" maxlength="10" style="width:45%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onchange="" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY">   <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> 
                                                </td>
                                                <td style="width:2.5cm" class="saludo1">Vigencia:</td>
                                                <td style="width:10%">
                                                    <input type="text" id="vigencia" name="vigencia" style="width:30%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"  value="<?php echo $_POST['vigencia']?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>     
                                                </td> 
                                            </tr>
                                            <tr>
                                                <td class="saludo1"> Recaudo:</td>
                                                <td >
                                                    <select name="tiporec" id="tiporec" onKeyUp="return tabular(event,this)" onChange="validar()" >
                                                        <option value="3" <?php if($_POST['tiporec']=='3') echo "SELECTED"; ?>>Otros Recaudos</option>
                                                    </select>
                                                </td>
                                                <?php $sqlr=""; ?>
                                                <td class="saludo1">No Liquid:</td>
                                                <td>
                                                    <input type="text" id="idrecaudo" name="idrecaudo" value="<?php echo $_POST['idrecaudo']?>" style="width:100%" onKeyUp="return tabular(event,this)" onChange="validar()">
                                                </td>
                                                <td class="saludo1">Recaudado en:</td>
                                                <td style="width:22%;">
                                                    <select name="modorec" id="modorec" onKeyUp="return tabular(event,this)" style="width:100%;" onChange="validar()" >
                                                        <option value="" >Seleccione...</option>
                                                        <option value="caja" <?php if($_POST['modorec']=='caja') echo "SELECTED"; ?>>Caja</option>
                                                        <option value="banco" <?php if($_POST['modorec']=='banco') echo "SELECTED"; ?>>Banco</option>
                                                    </select>
                                                </td>
                                            </tr>
                                            <?php
                                            if ($_POST['modorec']=='banco')
                                            {
                                                // echo "<tr><td class='saludo1'>Recaudado en:</td><td>";
                                                // echo"<select id='banco' name='banco' style='width:69%;' onChange='validar()' onKeyUp='return tabular(event,this)'>
                                                // <option value=''>Seleccione....</option>";
                                            
                                                // $sqlr="select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' ";
                                                // $res=mysql_query($sqlr,$linkbd);
                                                // while ($row =mysql_fetch_row($res)) 
                                                // {
                                                    // echo "<option value=$row[1] ";
                                                    // $i=$row[1];
                                                    // if($i==$_POST[banco])
                                                    // {
                                                        // echo "SELECTED";
                                                        // $_POST[nbanco]=$row[4];
                                                        // $_POST[ter]=$row[5];
                                                        // $_POST[cb]=$row[2];
                                                    // }
                                                    // echo ">".$row[2]." - Cuenta ".$row[3]."</option>";	

                                                // }	 	
                                                echo "<tr>
                                                    <td class='saludo1'>Cuenta :</td>
                                                    <td>
                                                        <input type='text' name='cb' id='cb' value='$_POST[cb]' style='width:80%;'/>&nbsp;
                                                        <a onClick=\"despliegamodal2('visible');\"  style='cursor:pointer;' title='Listado Cuentas Bancarias'>	
                                                            <img src='imagenes/find02.png' style='width:20px;'/>
                                                        </a>
                                                    </td>
                                                    <td colspan='4'>
                                                            <input type='text' id='nbanco' name='nbanco' style='width:100%;' value='$_POST[nbanco]'  readonly>
                                                    </td>
                                                            <input type='hidden' name='banco' id='banco' value='$_POST[banco]'/>
                                                            <input type='hidden' id='ter' name='ter' value='$_POST[ter]'/></td>
                                                </tr>";
                                        ?>
                                            <!-- </select> -->
                                            </td>
                                        
                                            </tr>
                                    <?php
                                }
                                        ?> 
                                    </tr>
                                    <tr>
                                        <td class="saludo1">Concepto:</td>
                                        <td colspan="5">
                                        <input name="concepto" style="width:100%" type="text" value="<?php echo $_POST['concepto'] ?>" onKeyUp="return tabular(event,this)">
                                        </td>
                                        <?php
                                        if($_POST['tiporec']==2)
                                        {
                                        ?>   
                                        <td class="saludo1">No Cuota:</td>
                                        <td>
                                        <input name="cuotas" size="1" type="text" value="<?php echo $_POST['cuotas'] ?>" readonly/>
                                        <input type="text" id="tcuotas" name="tcuotas" value="<?php echo $_POST['tcuotas'] ?>" size="1"  readonly/></td>
                                        <?php
                                        }
                                        ?>
                                    </tr>
                                    <tr>
                                        <td class="saludo1">Valor:</td>
                                        <td>
                                        <input type="text" id="valorecaudo" name="valorecaudo" value="<?php echo $_POST['valorecaudo']?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly ></td><td  class="saludo1">Documento: </td>
                                        <td >
                                        <input name="tercero" type="text" value="<?php echo $_POST['tercero']?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly>
                                        </td>
                                        <td class="saludo1">Contribuyente:</td>
                                        <td>
                                        <input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero']?>" style="width:100%" onKeyUp="return tabular(event,this) "  readonly>
                                        
                                        <input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct']?>" >
                                        
                                        <input type="hidden" value="1" name="oculto" id="oculto">
                                        <input type="hidden" value="<?php echo $_POST['trec']?>"  name="trec">
                                        <input type="hidden" value="0" name="agregadet"></td>
                                    </tr>
                                </table>
                                </td>
                                <td colspan="2" style="width:20%; background:url(imagenes/siglasideal.png); background-repeat:no-repeat; background-position:left; background-size: 70% 100%;" >
                                </td>  
                                </tr>
                            </table>
                            <div class="subpantallac7">
                            <?php 
                            if($_POST['oculto'] && $_POST['encontro']=='1')
                            {
                            switch($_POST['tiporec']) 
                                {
                                case 1: //********PREDIAL
                                    $sqlr="select *from tesoliquidapredial_det where tesoliquidapredial_det.idpredial=$_POST[idrecaudo] and estado ='S'  and 1=$_POST[tiporec]";
                                    // echo "$sqlr";
                                    $_POST['dcoding']= array(); 		 
                                    $_POST['dncoding']= array(); 		 
                                    $_POST['dvalores']= array(); 	
                                    $_POST['trec']='PREDIAL';
                                    $res=mysqli_query($linkbd,$sqlr);
                                //*******************CREANDO EL RECIBO DE CAJA DE PREDIAL ***********************
                                    while ($row =mysqli_fetch_row($res)) 
                                    {
                                    $vig=$row[1];
                                    if($vig==$vigusu)
                                    {
                                        $sqlr2="select * from tesoingresos where codigo='01'";
                                        $res2=mysqli_query($linkbd,$sqlr2);
                                        $row2 =mysqli_fetch_row($res2); 
                                        $_POST['dcoding'][]=$row2[0];
                                        $_POST['dncoding'][]=$row2[1]." ".$vig;			 		
                                        $_POST['dvalores'][]=$row[11];		 
                                        //	echo "Vig:$vig valor:$row[11] codigo:".$row2[0];
                                    }
                                    else
                                    {	
                                        $sqlr2="select * from tesoingresos where codigo='03'";
                                        $res2=mysqli_query($linkbd,$sqlr2);
                                        $row2 =mysqli_fetch_row($res2); 
                                        $_POST['dcoding'][]=$row2[0];
                                        $_POST['dncoding'][]=$row2[1]." ".$vig;			 		
                                        $_POST['dvalores'][]=$row[11];		
                                        //echo "Vig:$vig valor:$row[11] codigo:".$row2[0];
                                    }
                            
                                    }  
                                break;
                        
                                case 2: //***********INDUSTRIA Y COMERCIO
                                    $_POST['dcoding']= array(); 		 
                                    $_POST['dncoding']= array(); 		 
                                    $_POST['dvalores']= array(); 	
                                    $_POST['trec']='INDUSTRIA Y COMERCIO';	 
                                    $sqlr="select *from tesoindustria where tesoindustria.id_industria=$_POST[idrecaudo] and estado ='S' and 2=$_POST[tiporec]";
                                    //echo "$sqlr";
                                    $res=mysqli_query($linkbd,$sqlr);
                                    while ($row =mysqli_fetch_row($res)) 
                                    {
                                    $sqlr2="select * from tesoingresos where codigo='02'";
                                    $res2=mysqli_query($linkbd,$sqlr2);
                                    $row2 =mysqli_fetch_row($res2);
                                    $_POST['dcoding'][]=$row2[0];
                                    $_POST['dncoding'][]=$row2[1];			 		
                                    $_POST['dvalores'][]=$row[6]/$_POST['tcuotas'];		
                                    }
                                break;
                        
                                case 3: ///*****************otros recaudos *******************
                                    $_POST['trec']='OTROS RECAUDOS';	 
                                    // echo $_POST[tcobrorecibo];
                                    $_POST['dcoding']= array();
                                    $_POST['dncc']= array(); 		 
                                    $_POST['dncoding']= array(); 		 
                                    $_POST['dvalores']= array(); 
                                    $_POST['dfuentes'] = array();
                                    $sqlr="select *from tesosinrecaudos_det where tesosinrecaudos_det.id_recaudo=$_POST[idrecaudo] and estado ='S'  and 3=$_POST[tiporec]";
                                    //  echo "$sqlr";				 
                                    $res=mysqli_query($linkbd,$sqlr);
                                    while ($row =mysqli_fetch_row($res)) 
                                    {
                                        $_POST['dcoding'][]=$row[2];
                                        $_POST['dncc'][]=$row[5];
                                        $sqlr2="select nombre from tesoingresos where codigo='".$row[2]."'";
                                        $res2=mysqli_query($linkbd,$sqlr2);
                                        $row2 =mysqli_fetch_row($res2); 
                                        $_POST['dncoding'][]=$row2[0];			 		
                                        $_POST['dvalores'][]=$row[3];	
                                        $_POST['dfuentes'][]=$row[6];		 	
                                    }
                                break;
                                } 
                            }
                            ?>
                            <table class="inicio">
                                <tr>
                                    <td colspan="5" class="titulos">Detalle Recibo de Caja</td>
                                </tr>                  
                                <tr>
                                    <td class="titulos2" style="width: 10%;">Codigo</td>
                                    <td class="titulos2">Ingreso</td>
                                    <td class="titulos2" style="width: 10%;">Fuente</td>
                                    <td class="titulos2" style="width: 15%;">Valor</td>
                                </tr>
                                <?php 		
                                if ($_POST['elimina']!='')
                                { 
                                //echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
                                $posi=$_POST['elimina'];
                                unset($_POST['dcoding'][$posi]);	
                                unset($_POST['dncoding'][$posi]);			 
                                unset($_POST['dvalores'][$posi]);			  		 
                                $_POST['dcoding']= array_values($_POST['dcoding']); 		 
                                $_POST['dncoding']= array_values($_POST['dncoding']); 		 		 
                                $_POST['dvalores']= array_values($_POST['dvalores']); 		 		 		 		 		 
                                }	 
                                if ($_POST['agregadet']=='1')
                                {
                                $_POST['dcoding'][]=$_POST['codingreso'];
                                $_POST['dncoding'][]=$_POST['ningreso'];			 		
                                $_POST['dvalores'][]=$_POST['valor'];
                                $_POST['agregadet']=0;
                                ?>
                                <script>
                                        //document.form2.cuenta.focus();	
                                        document.form2.codingreso.value="";
                                        document.form2.valor.value="";	
                                        document.form2.ningreso.value="";				
                                        document.form2.codingreso.select();
                                        document.form2.codingreso.focus();	
                                </script>
                            <?php
                            }
                            $_POST['totalc']=0;
                            for ($x=0;$x<count($_POST['dcoding']);$x++)
                            {		 
                            echo "<tr>
                                    <td style='width:10%' class='saludo1'>
                                        <input name='dcoding[]' value='".$_POST['dcoding'][$x]."' style='width:100%;' type='text'>
                                    </td>
                                    <td  class='saludo1'>
                                        <input name='dncoding[]' value='".$_POST['dncoding'][$x]."' style='width:100%;' type='text' >
                                        <input name='dncc[]' value='".$_POST['dncc'][$x]."' style='width:100%;' type='hidden' >
                                    </td>
                                    <td style='width:15%' class='saludo1'>
                                        <input name='dfuentes[]' value='".$_POST['dfuentes'][$x]."' style='width:100%;' type='text'>
                                    </td>
                                    <td style='width:15%' class='saludo1'>
                                        <input name='dvalores[]' value='".$_POST['dvalores'][$x]."' style='width:100%;' type='text'>
                                    </td>
                                </tr>";
                            $_POST['totalc']=$_POST['totalc']+$_POST['dvalores'][$x];
                            $_POST['totalcf']=number_format($_POST['totalc'],2);
                            }
                                $resultado = convertir($_POST['totalc'],"PESOS");
                                $_POST['letras']=$resultado." PESOS M/CTE";
                            echo "<tr>
                                    <td style='width:10%'>
                                    </td>
                                    <td style='width:65%' class='saludo2' colspan='2'>Total</td>
                                    <td style='width:15%' class='saludo1'>
                                        <input name='totalcf' type='text' value='$_POST[totalcf]' style='width:100%;' readonly>
                                        <input name='totalc' type='hidden' value='$_POST[totalc]'>
                                    </td>
                                </tr>
                                <tr>
                                    <td style='width:20%' class='saludo1'>Son:</td>
                                    <td style='width:80%' colspan='3' >
                                        <input name='letras' type='text' style='width:100%;' value='$_POST[letras]' >
                                    </td>
                                </tr>";
                            ?> 
                        </table>
                        </div>
                    </div>
                </div>    

                <div class="tab">
					<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2;?> >
					<label id="clabel" for="tab-2">Retenciones</label>
					<div class="content" style="overflow-x:hidden;"> 
						<?php
							if(!$_POST['calculaRetencion']){
								$_POST['calculaRetencion'] = 0;
							}
							if ($_POST['manual'] == "0"){
								$coloracti = "#C00";
							}else{
								$coloracti = "#0F0";
							}
						?>
						<table class="inicio">
							<tr>
								<td class="titulos" colspan="10">Retenciones</td>
								<td class="cerrar" style="width:7%;"><a href="teso-principal.php">&nbsp;Cerrar</a></td>
							</tr>
							<tr>
								<td class="saludo1" style="width:12%;">Retencion y Descuento:</td>
								<td style="width:15%;">
									<select name="retencion" onChange="validar()" onKeyUp="return tabular(event,this)">
										<option value="">Seleccione ...</option>
										<?php
											$sqlr="SELECT * FROM tesoretenciones WHERE estado='S'";
											$res = mysqli_query($linkbd, $sqlr);
											while ($row = mysqli_fetch_row($res)){
												if("$row[0]" == $_POST['retencion']){
													echo "<option value='$row[0]' SELECTED>$row[1] - $row[2]</option>";
													$_POST['porcentaje'] = $row[5];
													$_POST['nretencion'] = $row[1]." - ".$row[2];
													if($_POST['porcentaje']>0){
														if($_POST['manual']!="0"){
															if($row[7]!='1'){
																//$_POST['vporcentaje'] = round((doubleVal($_POST['base'])*doubleVal($_POST['porcentaje']))/100);
																$_POST['vporcentaje'] = round((doubleVal($_POST['totalc'])*doubleVal($_POST['porcentaje']))/100);
															}else{
																$_POST['vporcentaje'] = round((doubleVal($_POST['iva'])*doubleVal($_POST['porcentaje']))/100); 
															}
															$ro='readonly';
														}
													}else{
														$ro='';
														if($_POST['vporcentaje'] == 0){
															$ro = '';
														}else{
															$ro = 'readonly';
														}
													}
												}else {
													echo "<option value='$row[0]'>$row[1] - $row[2]</option>";
												} 	 
											}
										?>
									</select>
									<input type="hidden" value="<?php echo $_POST['nretencion']?>" name="nretencion">
								</td>
								<td style="width:8%;" class="saludo1">Automatico:</td>
								<td style="width:8%;">
									<input type="hidden" id="contador" name="contador"  value="<?php echo $_POST['contador']; ?>" >
									<input type="hidden" id="oculto12" name="oculto12"  value="<?php echo $_POST['oculto12']; ?>">
									<input type="hidden" name="estado"  value="<?php echo $_POST['estado']; ?>" >
									<?php 
										$valuees="ACTIVO";
										$stylest="width:100%; background-color:#0CD02A ;color:#fff; text-align:center;";	
										echo "<input type='hidden' name='estado' id='estado' value='$valuees' style='$stylest' readonly />";		
									?>
									<input type='range' name='manual' id="manual" value='<?php echo $_POST['manual']?>' min ='0' max='1' step ='1' style='background: <?php echo $coloracti; ?>; width:100%;position: relative;float: left;' onChange='validar()'/></td>
								</td>
								<td style="width:6%;"><input id="porcentaje" name="porcentaje" type="text" size="5" value="<?php echo $_POST['porcentaje']?>" readonly>%</td>

								<td class="saludo1" style="width:4%;">Valor:</td>
								<td>
									<input class='inputnum' id="vporcentaje" name="vporcentaje" type="text" size="10" value="<?php echo $_POST['vporcentaje']?>" <?php echo $ro; ?>>
									<input type="hidden" name="calculaRetencion" id="calculaRetencion" value="<?php echo $_POST['calculaRetencion'] ?>">
								</td>
								<td style="width:10%;">
									<input type='hidden' class='inputnum' id="totaldes" name="totaldes" size="10" value="<?php echo $_POST['totaldes']?>" readonly>
									<input type="button" name="agregard" id="agregard" value="   Agregar   " onClick="agregardetalled()" ><input type="hidden" value="0" name="agregadetdes">
								</td>
							</tr>
							<?php
								if($_POST['calculaRetencion'] == 0){
									$_POST['ddescuentos'] = [];
									$_POST['dndescuentos'] = [];
									$_POST['dporcentajes'] = [];
									$_POST['ddesvalores'] = [];
									$_POST['dmanual'] = [];
									
									$valorRetencion = 0;
									$sqlrRetencion = "SELECT idretencion, porcentaje FROM ccpetdc_retenciones WHERE iddestino = '$_POST[idDestinoCompra]'";
									$resRetencion = mysqli_query($linkbd, $sqlrRetencion);
									while($rowRetencion = mysqli_fetch_row($resRetencion)){
										$sqlr = "SELECT iva FROM tesoretenciones WHERE id = '$rowRetencion[0]' AND estado = 'S'";
										$res = mysqli_query($linkbd, $sqlr);
										$row = mysqli_fetch_row($res);
										if($row[0] == 1){
											$valorRetencion = round((doubleVal($_POST['iva']) * doubleVal($rowRetencion[1])) / 100);
										}
										else{
											$valorRetencion = round((doubleVal($_POST['base']) * doubleVal($rowRetencion[1])) / 100);
										}

										
										$_POST['ddescuentos'][] = $rowRetencion[0];
										$_POST['dndescuentos'][] = buscaRetencionConCodigo($rowRetencion[0]);
										$_POST['dporcentajes'][] = $rowRetencion[1];
										$_POST['ddesvalores'][] = $valorRetencion;
										$_POST['dmanual'][] = $_POST['manual'];
									}
								}
								$_POST['valoregreso'] = $_POST['valor'];
								$_POST['valorretencion'] = $_POST['totaldes'];
								$_POST['valorcheque'] = doubleVal($_POST['valoregreso'])-doubleVal($_POST['valorretencion']);
								if ($_POST['eliminad'] != ''){ 
									$posi = $_POST['eliminad'];
									unset($_POST['ddescuentos'][$posi]);
									unset($_POST['dndescuentos'][$posi]);
									unset($_POST['dporcentajes'][$posi]);
									unset($_POST['ddesvalores'][$posi]);
									unset($_POST['dmanual'][$posi]);
									$_POST['ddescuentos'] = array_values($_POST['ddescuentos']); 
									$_POST['dndescuentos'] = array_values($_POST['dndescuentos']); 
									$_POST['dporcentajes'] = array_values($_POST['dporcentajes']); 
									$_POST['ddesvalores'] = array_values($_POST['ddesvalores']); 		 
									$_POST['dmanual'] = array_values($_POST['dmanual']); 		 
								}	 
								if ($_POST['agregadetdes']=='1'){
									$_POST['ddescuentos'][]=$_POST['retencion'];
									$_POST['dndescuentos'][]=$_POST['nretencion'];
									$_POST['dporcentajes'][]=$_POST['porcentaje'];
									$_POST['ddesvalores'][]=$_POST['vporcentaje'];
									$_POST['dmanual'][]=$_POST['manual'];
									$_POST['agregadetdes']='0';
									echo"
									<script>
										document.form2.porcentaje.value=0;
										document.form2.vporcentaje.value=0;	
										document.form2.retencion.value='';	
									</script>";
								}
							?>
						</table>
						<table class="inicio" style="overflow:scroll">
							<tr>
								<td class="titulos">Descuento</td>
								<td class="titulos">%</td>
								<td class="titulos">Valor</td>
								<td class="titulos2"><img src="imagenes/del.png" ><input type='hidden' name='eliminad' id='eliminad'></td>
							</tr>
							<?php
								$totaldes = 0;
								$iter='saludo1a';
								$iter2='saludo2';
								if(isset($_POST['ddescuentos'])){
									for ($x = 0; $x<count($_POST['ddescuentos']); $x++)
									{
										echo "
										<input type='hidden' name='dndescuentos[]' value='".$_POST['dndescuentos'][$x]."'>
										<input type='hidden' name='ddescuentos[]' value='".$_POST['ddescuentos'][$x]."' >
										<input type='hidden' name='dporcentajes[]' value='".$_POST['dporcentajes'][$x]."'>
										<input type='hidden' name='ddesvalores[]' value='".($_POST['ddesvalores'][$x])."'>
										<input type='hidden' name='dmanual[]' value='".($_POST['dmanual'][$x])."'>
										<tr class='$iter'>
											<td>".$_POST['dndescuentos'][$x]."</td>
											<td>".$_POST['dporcentajes'][$x]."</td>
											<td>".($_POST['ddesvalores'][$x])."</td>
											<td><a href='#' onclick='eliminard($x)'><img src='imagenes/del.png'></a></td>
										</tr>";
										$totaldes = $totaldes+($_POST['ddesvalores'][$x]);
										$aux=$iter;
										$iter=$iter2;
										$iter2=$aux;
									}
								}
								if(isset($totaldes)){
									$_POST['valorretencion'] = $totaldes;
									echo"
									<script>
										document.form2.totaldes.value='$totaldes';		
										document.form2.valorretencion.value='$totaldes';
									</script>";
									echo "<tr>
										<td colspan = '2' style='font-size:18px; text-align: center; color:gray !important; ' class='saludo1'>TOTAL:</td>
										<td class='saludo1'>
											$totaldes
										</td>
										<td></td>
									</tr>";	
								}
								$_POST['valorcheque'] = doubleVal($_POST['valoregreso'])-doubleVal($_POST['valorretencion']);
							?>
						</table>
					</div>
				</div>
	  <?php
	if($_POST['oculto']=='2')
	{
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
		$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
		
		$sqlValidacionFecha = "SELECT fecha FROM tesosinrecaudos WHERE id_recaudo = '$_POST[idrecaudo]' ";
		$resValidacionFecha = mysqli_query($linkbd,$sqlValidacionFecha);
		$rowValidacionFecha = mysqli_fetch_row($resValidacionFecha);

		$bloq=bloqueos($_SESSION['cedulausu'],$fechaf);	
		if($bloq>=1)
		{
			if ($fechaf >= $rowValidacionFecha[0]) 
			{
				//VALIDAR SI YA FUE GUARDADO
				switch($_POST['tiporec']) 
				{
					case 3: //OTROS RECAUDOS
						$sqlr="SELECT count(*) FROM tesosinreciboscaja WHERE id_recaudo=$_POST[idrecaudo] AND tipo='3' AND ESTADO='S'";
						$res=mysqli_query($linkbd,$sqlr);
						while($r=mysqli_fetch_row($res))
						{
							$numerorecaudos=$r[0];
						}

						if($numerorecaudos==0)
						{ 
							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
							$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
							$concecc=0;

							$sqlr="SELECT max(id_recibos) FROM tesosinreciboscaja  ";
							$res=mysqli_query($linkbd,$sqlr);
							while($r=mysqli_fetch_row($res))
							{
								$concecc=$r[0];	  
							}

							$concecc+=1;
					
							$sqlr="INSERT INTO comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) VALUES ($concecc,25,'$fechaf','$_POST[concepto]',0,$_POST[totalc],$_POST[totalc],0,'1')";
							mysqli_query($linkbd,$sqlr);
							$idcomp=mysqli_insert_id($linkbd);
							
							$sqlr="INSERT INTO pptocomprobante_cab (numerotipo,tipo_comp,fecha,concepto,vigencia,total_debito,total_credito,diferencia,estado) VALUES ($concecc,18,'$fechaf','INGRESOS PROPIOS $_POST[concepto]',$vigusu,0,0,0,'1')";
							mysqli_query($linkbd,$sqlr);
							  
							echo "<input type='hidden' name='ncomp' value='$idcomp'>";

							//DETALLE DEL COMPROBANTE CONTABLE
							for($x=0;$x<count($_POST['dcoding']);$x++)
							{
								//BUSQUEDA INGRESO
								$sqlri="SELECT * FROM tesoingresos_det WHERE codigo='".$_POST['dcoding'][$x]."' and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '".$_POST['dcoding'][$x]."' AND estado='S')";
								$resi=mysqli_query($linkbd,$sqlri);    
								while($rowi=mysqli_fetch_row($resi))
								{
									$porce=$rowi[5];
									$vi=$_POST['dvalores'][$x]*($porce/100);

									//busqueda cuenta presupuestal
									$sqlr="INSERT INTO pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo,tipomovimiento,uniejecutora,doc_receptor,fecha) VALUES ('".$rowi[6]."','".$_POST['tercero']."','INGRESO PROPIO',".$vi.",0,'1','$_POST[vigencia]',18,'$concecc','201','1','','$fechaf')";
									mysqli_query($linkbd,$sqlr); 
									
									//Selecciona cuenta presupuestal
									$sqlIngresos = "SELECT cuentapres FROM tesoingresos_det WHERE codigo = '".$_POST['dcoding'][$x]."' AND cuentapres != '' LIMIT 1";
									$resIngresos = mysqli_query($linkbd, $sqlIngresos);
									$rowIngresos = mysqli_fetch_row($resIngresos);

									$sqlPresupuesto = "INSERT INTO pptosinrecibocajappto (cuenta, idrecibo, valor, vigencia, fuente, medio_pago) VALUES ('$rowIngresos[0]', '$_POST[idcomp]', '".$_POST['dvalores'][$x]."', '$_POST[vigencia]', '".$_POST['dfuentes'][$x]."', 'CSF')";
									mysqli_query($linkbd, $sqlPresupuesto);
								
									//busqueda concepto contable
									$sq="SELECT fechainicial FROM conceptoscontables_det WHERE codigo='$rowi[2]' AND modulo='4' AND tipo='C' AND cc='".$_POST['dncc'][$x]."' AND fechainicial<'$fechaf' AND cuenta!='' ORDER BY fechainicial ASC";
									$re=mysqli_query($linkbd,$sq);
									while($ro=mysqli_fetch_assoc($re))
									{
										$_POST['fechacausa']=$ro["fechainicial"];
									}

									$sqlrc="SELECT * FROM conceptoscontables_det WHERE estado='S' and modulo='4' AND codigo='".$rowi[2]."' and tipo='C'  and cc='".$_POST['dncc'][$x]."' and fechainicial='".$_POST['fechacausa']."'";
									$resc=mysqli_query($linkbd,$sqlrc);	       
									while($rowc=mysqli_fetch_row($resc))
									{
										if($_POST['dcoding'][$x]==$_POST['cobrorecibo'])
										{    
											if($rowc[7]=='S')
											{
												$columna= $rowc[7];
											}
											else
											{
												$columna= 'N';
											}

											$cuentacont=$rowc[4];
										}
										else
										{
											$columna= $rowc[6];	
											$cuentacont=$rowc[4];			 
										}

										if($columna=='S')
										{				 
											$valorcred=$_POST['dvalores'][$x]*($porce/100);
											$valordeb=0;

											if($rowc[3]=='N')
											{								
												$sqlrpto="Select * from pptocuentas where estado='S' and cuenta='".$rowi[6]."' and vigencia='$vigusu'";
												$respto=mysqli_query($linkbd,$sqlrpto);	  
												$rowpto=mysqli_fetch_row($respto);
								
												$vi=$_POST['dvalores'][$x]*($porce/100);
								
												$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('25 $concecc','".$cuentacont."','".$_POST['tercero']."','".$rowc[5]."','Ingreso ".strtoupper($_POST['dncoding'][$x])."','',".$valordeb.",".$valorcred.",'1','".$_POST['vigencia']."')";
												mysqli_query($linkbd,$sqlr);
								
												if($_POST['modorec']=='caja')
												{				 
													$cuentacb=$_POST['cuentacaja'];
													$cajas=$_POST['cuentacaja'];
													$cbancos="";
												}

												if($_POST['modorec']=='banco')
												{
													$cuentacb=$_POST['banco'];				
													$cajas="";
													$cbancos=$_POST['banco'];
												}
							
												$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('25 $concecc','".$cuentacb."','".$_POST['tercero']."','".$rowc[5]."','Ingreso ".strtoupper($_POST['dncoding'][$x])."','',".$valorcred.",0,'1','".$_POST['vigencia']."')";
												mysqli_query($linkbd,$sqlr);		
											}
										}
									}
								}
							}	

							//insercion de cabecera recaudos

							$sqlr="insert into tesosinreciboscaja (id_comp,fecha,vigencia,id_recaudo,recaudado,cuentacaja,cuentabanco,valor,estado,tipo) values($idcomp,'$fechaf',".$vigusu.",$_POST[idrecaudo],'$_POST[modorec]','$cajas','$cbancos','$_POST[totalc]','S','$_POST[tiporec]')";	  
							if (!mysqli_query($linkbd,$sqlr))
							{
								echo "
									<script>
										despliegamodalm('visible','2','No se pudo ejecutar la petici�n');
										document.getElementById('valfocus').value='2';
									</script>";
							}
							else
							{
								echo "<script>despliegamodalm('visible','1','Se ha almacenado el Recibo de Caja con Exito ');</script>";
								$sqlr="update tesosinrecaudos set estado='P' WHERE ID_RECAUDO=$_POST[idrecaudo]";
								mysqli_query($linkbd,$sqlr);

								?>
									<script>
									document.form2.numero.value="";
									document.form2.valor.value=0;
									</script>
								<?php
							}
						}
						else
						{
							echo "<table ><tr><td class='saludo1'><center>Ya Existe un Recibo de Caja para esta Liquidacion <img src='imagenes/alert.png'></center></td></tr></table>";
						}

					break;

					//INDUSTRIA Y COMERCIO
				} //fin del switch

				$_POST['ncomp']=$concecc;
				//GUARDAR DETALLE DEL RECIBO DE CAJA
				for($x=0;$x<count($_POST['dcoding']);$x++)
				{
					$sqlr="INSERT into tesosinreciboscaja_det (id_recibos,ingreso,valor,estado) values($concecc,'".$_POST['dcoding'][$x]."',".$_POST['dvalores'][$x].",'S')";	  
					mysqli_query($linkbd,$sqlr);  
				}		

				//FIN DETALLE RECIBO DE CAJA
			}
			else 
			{
				echo "<script>despliegamodalm('visible', '2', 'Fecha de actual documento inferior a la del anterior documento');</script>";
			}	
		}
		else
		{
			echo "<script>despliegamodalm('visible', '2', 'Fecha bloqueada');</script>";
		}		 
	} 
?>	
<div id="bgventanamodal2">
            <div id="ventanamodal2">
                <IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"> 
                </IFRAME>
            </div>
       	</div>	
</form>
 </td></tr>
</table>
</body>
</html>