<?php

    require __DIR__ . '/vendor/autoload.php';
    
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="jquery-1.11.0.min.js"></script> 
		<script type="text/javascript" src="css/programas.js"></script>
		<script type="text/javascript" src="css/calendario.js"></script>
		<script>
			function verUltimaPos(idcta, tiporeca, filas, filtro){
				var scrtop=$('#divdet').scrollTop();
				var altura=$('#divdet').height();
				var numpag=$('#nummul').val();
				var limreg=$('#numres').val();
				if((numpag<=0)||(numpag==""))
					numpag=0;
				if((limreg==0)||(limreg==""))
					limreg=10;
				numpag++;
				location.href="teso-anularrecibover.php?idrecibo="+idcta+"&tiporeca="+tiporeca+"&scrtop="+scrtop+"&totreg="+filas+"&altura="+altura+"&numpag="+numpag+"&limreg="+limreg+"&filtro="+filtro;
			}
			function buscarbotonfiltro()
			{
				if((document.form2.fechaini.value != "" && document.form2.fechafin.value == "") || (document.form2.fechaini.value == "" && document.form2.fechafin.value != "")){
					alert("Falta digitar fecha");
				}else{
					document.getElementById('numpos').value=0;
					document.getElementById('nummul').value=0;
					document.form2.submit();
				}
				
			}
			function numsig(){
				document.getElementById('nummul').value=parseInt(document.getElementById('nummul').value)+1;
				document.getElementById('numpos').value=parseInt(document.getElementById('numres').value)*parseInt(document.getElementById('nummul').value);
				document.getElementById('oculto').value=1;
				document.form2.submit(); 
			}
			function numant(){
				document.getElementById('nummul').value=parseInt(document.getElementById('nummul').value)-1;
				document.getElementById('numpos').value=parseInt(document.getElementById('numres').value)*parseInt(document.getElementById('nummul').value);
				document.getElementById('oculto').value=1;
				document.form2.submit(); 
			}
			function saltopag(pag){
				document.getElementById('nummul').value=parseInt(pag)-1;
				document.getElementById('numpos').value=parseInt(document.getElementById('numres').value)*parseInt(document.getElementById('nummul').value);
				document.getElementById('oculto').value=1;
				document.form2.submit();
			}
			function cambionumero(){
				document.getElementById('numres').value=document.getElementById('renumres').value;
				document.getElementById('nummul').value=0;
				document.getElementById('numpos').value=0;
				document.getElementById('oculto').value=1;
				document.form2.submit(); 
			}
			function crearexcel(){
				document.form2.action="teso-anularrecibodecajaexcel.php";
				document.form2.target="_BLANK";
				document.form2.submit();
				document.form2.action="";
				document.form2.target="";
			}
		
			function buscacta(e){
				if (document.form2.cuenta.value!=""){
					document.form2.bc.value='1';
					document.form2.submit();
				}
			}
			function validar(){
				document.form2.submit();
			}
			function buscater(e){
				if (document.form2.tercero.value!=""){
					document.form2.bt.value='1';
					document.form2.submit();
				}
			}
			function agregardetalle(){
				if(document.form2.numero.value!="" &&  document.form2.valor.value>0 &&  document.form2.banco.value!=""){ 
					document.form2.agregadet.value=1;
					//document.form2.chacuerdo.value=2;
					document.form2.submit();
				}
				else {
					alert("Falta informacion para poder Agregar");
				}
			}
			function eliminar(idr){
				if (confirm("Esta Seguro de Eliminar el Recibo de Caja No "+idr)){
					document.form2.oculto.value=2;
					document.form2.var1.value=idr;
					document.form2.submit();
				}
			}
			function guardar(){
				if (document.form2.fecha.value!=''){
					if (confirm("Esta Seguro de Guardar")){
						document.form2.oculto.value=2;
						document.form2.submit();
					}
				}
				else{
					alert('Faltan datos para completar el registro');
					document.form2.fecha.focus();
					document.form2.fecha.select();
				}
			}
			function pdf(){
				document.form2.action="teso-pdfconsignaciones.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
				document.form2.action="";
				document.form2.target="";
			}

            function despliegamodalm(_valor,_tip,mensa,pregunta){
                document.getElementById("bgventanamodalm").style.visibility=_valor;
                if(_valor=="hidden"){document.getElementById('ventanam').src="";}
                else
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
                            document.getElementById('ventanam').src="ventana-consulta2.php?titulos="+mensa+"&idresp="+pregunta;break;
                    }
                }
            }

            function respuestaconsulta(estado,pregunta){
                if(estado=="S")
                {
                    switch(pregunta)
                    {
                        case "1":	document.form2.oculto.value=2;
                                    document.form2.submit();
                                    break;
                        case "2":	var fechast=document.form2.fecha.value.split('/');
                                    document.form2.vigencia.value=document.form2.vigesistem.value=fechast[2];
                                    break;
                    }
                }
                else
                {
                    switch(pregunta)
                    {
                        case "1":	break;
                        case "2":	var fechast=document.form2.fecha.value.split('/');
                                    document.form2.vigesistem.value=fechast[2];
                                    break;
                    }
                }
                document.form2.submit();
            }
		</script>
		<?php
			if(isset($_GET['fini']) && isset($_GET['ffin'])){
				if(!empty($_GET['fini']) && !empty($_GET['ffin'])){
					$_POST['fecha']=$_GET['fini'];
					$_POST['fecha2']=$_GET['ffin'];
				}
			}

			$fech1 = explode("/",$_POST['fechaini']);
			$fech2 = explode("/",$_POST['fechafin']);
			$f1 = $fech1[2]."-".$fech1[1]."-".$fech1[0];
			$f2 = $fech2[2]."-".$fech2[1]."-".$fech2[0];

			$scrtop=$_GET['scrtop'];
			if($scrtop=="") $scrtop=0;
			echo"<script>
				window.onload=function(){
					$('#divdet').scrollTop(".$scrtop.")
				}
			</script>";
			$gidcta=$_GET['idcta'];
			if(isset($_GET['filtro']))
				$_POST['nombre']=$_GET['filtro'];
		?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("teso");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<a href="teso-recibocaja.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a>
					<a class="mgbt"><img src="imagenes/guardad.png"/></a>
					<a class="mgbt"><img src="imagenes/buscad.png" /></a>
					<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a href="#" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
					<a onclick="crearexcel()" class="mgbt"><img src="imagenes/excel.png" title="Excel"/></a>
				</td>
			</tr>	
		</table>
        <div id="bgventanamodalm" class="bgventanamodalm">
            <div id="ventanamodalm" class="ventanamodalm">
                <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
                </IFRAME>
            </div>
        </div>
		<?php
			if($_GET['numpag']!=""){
				$oculto=$_POST['oculto'];
				if($oculto!=2){
					$_POST['numres']=$_GET['limreg'];
					$_POST['numpos']=$_GET['limreg']*($_GET['numpag']-1);
					$_POST['nummul']=$_GET['numpag']-1;
				}
			}else{
				if($_POST['nummul']==""){
					$_POST['numres']=10;
					$_POST['numpos']=0;
					$_POST['nummul']=0;
				}
			}
		?>
		<form name="form2" method="post" action="teso-anularecibocaja.php">
			<table  class="inicio">
				<tr >
					<td class="titulos" colspan="12">:. Anular Recibos de Caja</td>
					<td width="70" class="cerrar" ><a href="teso-principal.php">Cerrar</a></td>
				</tr>
				<tr>
					<td class="tamano01" style="width:3.6cm;">N&uacute;mero recibo:</td>
					<td style="width:10%;"><input type="search" name="numero" id="numero" value="<?php echo $_POST['numero'];?>" style="width:100%;"/></td>
					<td class="tamano01" style="width:3.6cm;">Concepto recibo:</td>
					<td style="width:20%;"><input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre'];?>" style="width:100%;"/></td>
					<td class="tamano01" >Fecha inicial: </td>
					<td style="width:10%;"><input type="search" name="fechaini" id="fc_1198971545" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo $_POST['fechaini'];?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:75%" onchange="">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" class="icobut" title="Calendario"></td>
					<td class="tamano01" >Fecha final: </td>
					<td style="width:10%;"><input type="search" name="fechafin"  id="fc_1198971546" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo $_POST['fechafin'];?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:75%" onchange="">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');"  class="icobut" title="Calendario"></td>  
					<td style="padding-bottom:1px"><em class="botonflecha" onClick="buscarbotonfiltro();">Buscar</em></td>
				</tr>                  
			</table>
			
			<input id="oculto" name="oculto" type="hidden" value="1">
			<input id="var1" name="var1" type="hidden" value=<?php echo $_POST['var1'];?> >
			<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres'];?>"/>
			<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos'];?>"/>
			<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul'];?>"/>

			<div class="subpantallap" style="height:68.5%; width:99.6%;" id="divdet">
				<?php

					$oculto = $_POST['oculto'];

					if($_POST['oculto'] == 2){
						$sqlr = "select * from tesoreciboscaja where id_recibos=$_POST[var1]";
						$resp = mysqli_query($linkbd,$sqlr);
						$row = mysqli_fetch_row($resp);
						
						//********Comprobante contable en 000000000000
                        
                        $bloq=bloqueos($_SESSION['cedulausu'],$row[2]);
                        if($bloq>=1){
                            
                            $sqlr="update comprobante_cab set total_debito=0,total_credito=0,estado='0' where tipo_comp='5' and numerotipo=$row[0]";
                            mysqli_query($linkbd,$sqlr);
                            $sqlr="update comprobante_det set valdebito=0,valcredito=0 where id_comp='5 $row[0]'";
                            mysqli_query($linkbd,$sqlr);
                            
                            //********PREDIAL O RECAUDO SE ACTIVA COLOCAR 'S'
                            if($row[10]=='1'){
                                $sql="SELECT FIND_IN_SET($_POST[var1],recibo),idacuerdo FROM tesoacuerdopredial ";
                                $result=mysqli_query($linkbd,$sql);
                                $val=0;
                                $compro=0;

                                while($fila = mysqli_fetch_row($result)){
                                    if($fila[0]!=0){
                                        $val=$fila[0];
                                        $compro=$fila[1];
                                        break;
                                    }
                                }

                                if($val>0){
                                    $valrem=",$_POST[var1]";
                                    $sql="UPDATE tesoacuerdopredial SET cuota_pagada=cuota_pagada-1, abono=abono-(valor_pago/cuotas) WHERE idacuerdo = '$compro' ";
                                    mysqli_query($linkbd,$sql);
                                }else{
                                    $sqlr="update tesoliquidapredial set estado='S' where idpredial=$row[4]";
                                    mysqli_query($linkbd,$sqlr);
                                    //**** AVALUOS ****
                                    $sqlr="select * from tesoliquidapredial  where idpredial=$row[4]";
                                    $res=mysqli_query($linkbd,$sqlr);
                                    $rf=mysqli_fetch_row($res);
                                    $codcat=$rf[1];
                                    $sqlr="select * from tesoliquidapredial_det  where idpredial=$row[4]";
                                    $res=mysqli_query($linkbd,$sqlr);

                                    $tenant_db = \Laravel\DB::connectWithDomain(\Laravel\Route::currentDomain());

                                    $stmt = $tenant_db->prepare('SELECT `id` FROM `predios` WHERE `codigo_catastro` = ? LIMIT 1');
                                    $stmt->bind_param('s', $codcat);
                                    if (! $stmt->execute()) {
                                        echo($tenant_db->error);
                                    }
                                    $result = $stmt->get_result();
                                    $predio_id = $result->fetch_array(MYSQLI_NUM)[0];

                                    //$predio_id = mysqli_fetch_row(mysqli_query($linkbd, "SELECT id FROM predios WHERE codigo_catastro = " . $codcat))[0];

                                    while($rf=mysqli_fetch_row($res))
                                    {
                                        $sqlr="update tesoprediosavaluos set pago='S' where codigocatastral='$codcat' and vigencia='$rf[1]'";
                                        mysqli_query($linkbd,$sqlr);

                                        // Anular Pago Financiero AMS
                                        if ($predio_id != null) {
                                            

                                            $stmt = $tenant_db->prepare('UPDATE `predio_avaluos` SET `pagado` = 0 WHERE `predio_id` = ? AND `vigencia` = ?');
                                            $stmt->bind_param('ii', $predio_id, $rf[1]);
                                            if (! $stmt->execute()) {
                                                echo($tenant_db->error);
                                            }

                                            /* mysqli_query($linkbd, "UPDATE predio_avaluos SET pagado = 0 WHERE predio_id = " . $predio_id . " AND vigencia = '" . $rf[1] ."'"); */
                                            $stmt = $tenant_db->prepare('UPDATE `factura_predials` SET `data` = (SELECT JSON_REPLACE(data, \'$.factura_pagada\', false) FROM `factura_predials` WHERE `id` = ? LIMIT 1) WHERE `id` = ?');
                                            $stmt->bind_param('ii', $row[4], $row[4]);
                                            if (! $stmt->execute()) {
                                                echo($tenant_db->error);
                                            }

                                            /* mysqli_query($linkbd, "UPDATE factura_predials SET data = (SELECT JSON_REPLACE(data, '$.factura_pagada', false) FROM factura_predials WHERE id = " . $row[4] . ") WHERE id = " . $row[4]); */
                                        }
                                    }
                                }
                            }

                            if($row[10]=='2'){ 
                                $sqlr="update tesoindustria set estado='S' where id_industria=$row[4]";
                                mysqli_query($linkbd,$sqlr);		 
                            }

                            if($row[10]=='3'){
                                $sqlr="update tesorecaudos set estado='S' where id_recaudo=$row[4]";
                                mysqli_query($linkbd,$sqlr);
                            } 

                            //******** RECIBO DE CAJA ANULAR 'N'	 
                            $sqlr="update tesoreciboscaja set estado='N' where id_recibos=$row[0]";
                            mysqli_query($linkbd,$sqlr);
                            //******** Disminuir En 1 cuota predial
                        }else{
                            echo"<script>despliegamodalm('visible','2','No Tiene los Permisos para Modificar este Documento');</script>";
                        }
					}
					$oculto=$_POST['oculto'];
					$crit1=" ";
					$crit2=" ";

					if ($_POST['numero']!=""){
						$crit1=" AND tesoreciboscaja.id_recibos LIKE '".$_POST['numero']."' ";
					}
					
					if ($_POST['nombre']!=""){
						$crit2=" AND tesoreciboscaja.descripcion LIKE '".$_POST['nombre']."'  ";
					}
					
					$sqlr="SELECT * FROM tesoreciboscaja WHERE tesoreciboscaja.estado <> '' ".$crit1.$crit2." ORDER BY tesoreciboscaja.id_recibos DESC";
					if(isset($_POST['fechaini']) && isset($_POST['fechafin'])){
						if(!empty($_POST['fechaini']) && !empty($_POST['fechafin'])){
							$sqlr="SELECT * FROM tesoreciboscaja WHERE tesoreciboscaja.estado <> '' ".$crit1.$crit2." AND fecha BETWEEN '$f1' AND '$f2' ORDER BY tesoreciboscaja.id_recibos DESC";
						}
					}

					$resp = mysqli_query($linkbd,$sqlr);
					$ntr = mysqli_num_rows($resp);

					$_POST['numtop'] = $ntr;

					$nuncilumnas = ceil($_POST['numtop']/$_POST['numres']);
					
					$cond2 = "";

					if ($_POST['numres'] != "-1"){ $cond2="LIMIT $_POST[numpos], $_POST[numres]";}

					$sqlr="SELECT * FROM tesoreciboscaja WHERE tesoreciboscaja.estado <> '' ".$crit1.$crit2." ORDER BY tesoreciboscaja.id_recibos DESC $cond2 ";
					if(isset($_POST['fechaini']) && isset($_POST['fechafin'])){
						if(!empty($_POST['fechaini']) && !empty($_POST['fechafin'])){
							$sqlr="SELECT * FROM tesoreciboscaja WHERE tesoreciboscaja.estado <> '' ".$crit1.$crit2." AND fecha BETWEEN '$f1' AND '$f2' ORDER BY tesoreciboscaja.id_recibos DESC $cond2";
						}
					}                 
					
					$resp = mysqli_query($linkbd,$sqlr);

					$numcontrol=$_POST['nummul']+1;
					if(($nuncilumnas==$numcontrol)||($_POST['numres']=="-1")){
						$imagenforward="<img src='imagenes/forward02.png' style='width:17px'>";
						$imagensforward="<img src='imagenes/skip_forward02.png' style='width:16px' >";
					}else{
						$imagenforward="<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsig()'>";
						$imagensforward="<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltopag(\"$nuncilumnas\")'>";
					}
					if(($_POST['numpos']==0)||($_POST['numres']=="-1")){
						$imagenback="<img src='imagenes/back02.png' style='width:17px'>";
						$imagensback="<img src='imagenes/skip_back02.png' style='width:16px'>";
					}else{
						$imagenback="<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numant();'>";
						$imagensback="<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltopag(\"1\")'>";
					}

					$con=1;

					echo "<table class='inicio' align='center'  >
						<tr>
							<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
							<td class='submenu'>
								<select name='renumres' id='renumres' onChange='cambionumero();' style='width:100%'>
									<option value='10'"; if ($_POST['renumres']=='10'){echo 'selected';} echo ">10</option>
									<option value='20'"; if ($_POST['renumres']=='20'){echo 'selected';} echo ">20</option>
									<option value='30'"; if ($_POST['renumres']=='30'){echo 'selected';} echo ">30</option>
									<option value='50'"; if ($_POST['renumres']=='50'){echo 'selected';} echo ">50</option>
									<option value='100'"; if ($_POST['renumres']=='100'){echo 'selected';} echo ">100</option>
									<option value='-1'"; if ($_POST['renumres']=='-1'){echo 'selected';} echo ">Todos</option>
								</select>
							</td>
						</tr>
						<tr>
							<td colspan='2' id='RecEnc'>Recibos de caja encontrados: $ntr2</td>
						</tr>
						<tr>
							<td style='width:5%;' class='titulos2'>No Recibo</td>
							<td style='width:20%;' class='titulos2'>Concepto</td>
							<td style='width:7%;' class='titulos2'>Fecha</td>
							<td style='width:25%;' class='titulos2'>Contribuyente</td>
							<td style='width:10%;' class='titulos2'>Valor</td>
							<td style='width:5%;' class='titulos2'>No Liquid.</td>
							<td style='width:5%;' class='titulos2'>Tipo</td>
							<td style='width:5%;' class='titulos2'>ESTADO</td>
							<td style='width:5%;' class='titulos2'><center>Anular</td>
						</tr>";	
					$iter='saludo1a';
					$iter2='saludo2';
					$tipos=array('Predial','Industria y Comercio','Otros Recaudos');

					if($_POST['fechaini'] == '' && $_POST['fechafin'] == '' && $_POST['nombre'] == '' && $_POST['numero'] == '')
					{
						echo "
						<table class='inicio'>
							<tr>
								<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>Utilice el filtro de busqueda</td>
							</tr>
						</table>";
						$nuncilumnas = 0;
					}
					elseif(mysqli_num_rows($resp) == 0 || mysqli_num_rows($resp) == '0')
					{
						echo "
						<table class='inicio'>
							<tr>
								<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>No hay resultados de su busqueda.</td>
							</tr>
						</table>";
					}
					else
					{
						while ($row =mysqli_fetch_row($resp)) 
						{
							$ntr2 = $ntr;

							echo "<script>document.getElementById('RecEnc').innerHTML = 'Recibos de caja encontrados: $ntr2'</script>";

							if($row[10]==1){$sqlrt="select tercero from tesoliquidapredial where tesoliquidapredial.idpredial=$row[4]";}
							if($row[10]==2){$sqlrt="select tercero from tesoindustria where $row[4]=tesoindustria.id_industria";}
							if($row[10]==3){$sqlrt="select tercero from tesorecaudos where tesorecaudos.id_recaudo=$row[4]";}
							$rest=mysqli_query($linkbd, $sqlrt);
							$rowt=mysqli_fetch_row($rest);	 	
							$ntercero=buscatercero($rowt[0]);
							if ($row[9]=="S"){$imgsem="src='imagenes/sema_verdeON.jpg' title='Activo'";}
							else{$imgsem="src='imagenes/sema_rojoON.jpg' title='Inactivo'";}
							if($gidcta!=""){
								if($gidcta==$row[0]){
									$estilo='background-color:yellow';
								}
								else{
									$estilo="";
								}
							}
							else{
								$estilo="";
							}	
							$idcta="'$row[0]'";
							$tiporeca="'$row[10]'";
							$numfil="'$filas'";
							$filtro="'$_POST[nombre]'";

							echo"
							<input type='hidden' name='nreciboE[]' value='".$row[0]."'/>
							<input type='hidden' name='conceptoE[]' value='".$row[11]."' />
							<input type='hidden' name='fechaE[]' value='".$row[2]."' />
							<input type='hidden' name='nomContribuyenteE[]' value='$ntercero' />
							<input type='hidden' name='valorE[]' value='".number_format($row[8],2)."' />
							<input type='hidden' name='nliquiE[]' value='".$row[4]."' />
							<input type='hidden' name='tipoE[]' value='".$tipos[$row[10]-1]."' /> 
							";
							
							if ($row[9]=='S'){
								echo"
								<input type='hidden' name='estadoE[]' value='ACTIVO'>";
							}
							if ($row[9]=='N'){
								echo"
								<input type='hidden' name='estadoE[]' value='ANULADO'>";
							}
							if ($row[9]=='P'){
								echo"
								<input type='hidden' name='estadoE[]' value='PAGO'>";
							}
							
							echo"
							<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
									onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos($idcta, $tiporeca, $numfil, $filtro)\" style='text-transform:uppercase; $estilo'>
									<td>$row[0]</td>
									<td>$row[11]</td>
									<td>$row[2]</td>
									<td>$ntercero</td>
									<td>".number_format($row[8],2)."</td>
									<td>$row[4]</td>
									<td>".$tipos[$row[10]-1]."</td>
									<td style='text-align:center;'><img $imgsem style='width:18px' ></td>";
							if ($row[9]=='S')
							echo "<td style='text-align:center;'><a href='#' onClick=eliminar($row[0])><img src='imagenes/anular.png'></a></td>";
							if ($row[9]=='N')
							echo "
								<td></td>
							</tr>";
							$con+=1;
							$aux=$iter;
							$iter=$iter2;
							$iter2=$aux;
							$filas++;
						}	
					}

					echo"</table>
					<table class='inicio'>
						<tr>
							<td style='text-align:center;'>
								<a href='#'>$imagensback</a>&nbsp;
								<a href='#'>$imagenback</a>&nbsp;&nbsp;";
								if($nuncilumnas<=9){$numfin=$nuncilumnas;}
								else{$numfin=9;}
								for($xx = 1; $xx <= $numfin; $xx++)
								{
									if($numcontrol<=9){$numx=$xx;}
									else{$numx=$xx+($numcontrol-9);}
									if($numcontrol==$numx){echo"<a href='#' onClick='saltopag(\"$numx\")'; style='color:#24D915'> $numx </a>";}
									else {echo"<a href='#' onClick='saltopag(\"$numx\")'; style='color:#000000'> $numx </a>";}
								}
								echo"&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
							</td>
						</tr>
					</table>";
				?>
			</div>
		</form>
	</body>
</html>
