<?php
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
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function buscacta(e){
				if (document.form2.cuenta.value!=""){
					document.form2.bc.value='1';
					document.form2.submit();
				}
			}
			function buscactap(e){
				if (document.form2.cuentap.value!=""){
					document.form2.bcp.value='1';
					document.form2.submit();
				}
			}
			function validar(){
				document.form2.submit();
			}
			function guardar(){
				if (document.form2.codigo.value!='' && document.form2.nombre.value!=''){
					if (confirm("Esta Seguro de Guardar")){
						document.form2.oculto.value=2;
						document.form2.action="teso-sanciones.php";
						document.form2.submit();
					}
				}else{
					alert("Comprobante descuadrado o faltan informacion");
				}
			}
			function despliegamodal2(_valor,_nomve){
				document.getElementById("bgventanamodal2").style.visibility=_valor;
				if(_valor=="hidden"){
					document.getElementById('ventana2').src="";
				}else{
					document.getElementById('ventana2').src="cuentas-ventana01.php";
					switch(_nomve){
						case "1":	document.getElementById('ventana2').src="cuentas-ventana01.php";break;
						case "2":	document.getElementById('ventana2').src="scuentasppto-ventana01.php?ti=1";break;
					}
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
					<a href="teso-sanciones.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a> 
					<a onClick="guardar();" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>
					<a href="teso-buscasanciones.php" class="mgbt" > <img src="imagenes/busca.png" title="Buscar"/></a>
					<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda"/></a> 
					<a onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt" ><img src="imagenes/nv.png" title="Nueva ventana"></a> 
					<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
				</td>
			</tr>		  
		</table>
		<form name="form2" method="post" action="">
			<?php
				$vigencia=date('Y');
				if(!$_POST['oculto']){
					$fec=date("d/m/Y");
					$_POST['fecha']=$fec;
					$_POST['valoradicion']=0;
					$_POST['valorreduccion']=0;
					$_POST['valortraslados']=0;
					$_POST['valor']=0;
				}
				//**** busca cuentas
				if($_POST['bcp']!=''){
					$nresul=buscacuentapres($_POST['cuentap'],1);			
					if($nresul!=''){
						$_POST['ncuentap']=$nresul;
					}else{
						$_POST['ncuentap']="";	
					}
				}
				if($_POST['bc']!=''){
					$nresul=buscacuenta($_POST['cuenta'],1);			
					if($nresul!=''){
						$_POST['ncuenta']=$nresul;
					}else{
					$_POST['ncuenta']="";	
					}
				}
			?>
			<table class="inicio">
				<tr >
					<td class="titulos" colspan="9">Crear Sancion </td>
					<td style="width:10%;" class="cerrar" ><a href="teso-principal.php"> Cerrar</a></td>
				</tr>
				<tr >
					<td style="width:5%;" class="saludo1">Codigo:  </td>
					<td style="width:10%;">
						<input name="codigo" id='codigo' type="text" value="<?php echo $_POST['codigo']?>" maxlength="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" ></td>
					<td style="width:5%;" class="saludo1">Nombre:        </td>
					<td style="width:30%;">
						<input name="nombre" type="text" value="<?php echo $_POST['nombre']?>"  onKeyUp="return tabular(event,this)" style="width:100%;">        </td>
					<td style="width:6%;" class="saludo1">Porcentaje:</td>
					<td >
						<input id="valor" name="valor" type="text" value="<?php echo $_POST['valor']?>" onKeyUp="return tabular(event,this)"  onKeyPress="javascript:return solonumeros(event)" style="width:25%;"> % <input type="hidden" name="oculto" value="1"></td>
				</tr> 
			</table>
			<table class="inicio">
				<tr><td colspan="5" class="titulos">Detalle Sancion </td></tr>
				<tr>
					<td style="width:10%;" class="saludo1">Cuenta Contable: </td>
					<td colspan="2" style="width:60%;" valign="middle" >
						
						<input type="text" id="cuenta" name="cuenta" style="width:10%"  onKeyPress="javascript:return solonumeros(event)" 
					onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta']?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();">
						
						<input type="hidden"  value="" name="bc"><a onClick="despliegamodal2('visible','1');"  style='cursor:pointer;' title='Listado Cuentas Contables'><img src='imagenes/find02.png' style='width:20px;'/>
						</a>
						
					<input name="ncuenta" type="text" style="width:50%;" value="<?php echo $_POST['ncuenta']?>"  readonly >
					</td>
				</tr>
				<tr>
					<td style="width:10%;" class="saludo1">Cuenta presupuestal: </td>
					<td colspan="2" style="width:60%;" valign="middle" >
						<input type="text" id="cuentap" style="width:10%" name="cuentap"  onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscactap(event)" value="<?php echo $_POST['cuentap']?>" onClick="document.getElementById('cuentap').focus();document.getElementById('cuentap').select();"> 
						<input type="hidden" value="" name="bcp" id="bcp"><a onClick="despliegamodal2('visible','2');"  style='cursor:pointer;' title='Listado Cuentas Contables'><img src="imagenes/find02.png" style="width:20px"></a>
						<input name="ncuentap" type="text" style="width:50%;" value="<?php echo $_POST['ncuentap']?>" readonly>
					</td>
				</tr> 
			</table>
			<?php
				//**** busca cuenta
				if($_POST['bc']!=''){
					$nresul=buscacuenta($_POST['cuenta']);
					if($nresul!=''){
						$_POST['ncuenta']=$nresul;
						echo"
						<script>
							document.getElementById('cuentap').focus();
							document.getElementById('cuentap').select();
							document.getElementById('bc').value='';
						</script>";
					}else{
						$_POST['ncuenta']="";
						echo"
						<script>
							alert('Cuenta Incorrecta');
							document.form2.cuenta.focus();
						</script>";
					}
				}
				//**** busca cuenta
				if($_POST['bcp']!=''){
					$nresul=buscacuentapres($_POST['cuentap'],1);
					if($nresul!=''){
						$_POST['ncuentap']=$nresul;
						echo"
						<script>
							document.getElementById('codigo').focus();
							document.getElementById('codigo').select();
							document.getElementById('bcp').value='';
						</script>";
					}else{
						$_POST['ncuentap']="";
						echo"
						<script>
							alert('Cuenta Incorrecta');
							document.form2.cuentap.focus();
							document.form2.cuentap.select();
						</script>";
					}
				}
			?>
			<div id="bgventanamodal2">
				<div id="ventanamodal2">
					<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"> 
					</IFRAME>
				</div>
			</div>
			<?php
				$oculto=$_POST['oculto'];
				if($_POST['oculto']=='2'){
					if ($_POST['nombre']!="" and $_POST['codigo']!="" ){  
						$nr="1";
						$sqlr="INSERT INTO tesosanciones (id_sancion,nombre,cuentacontable,cuentapptal,porcentaje,estado)VALUES ('$_POST[codigo]','".utf8_decode($_POST['nombre'])."','$_POST[cuenta]','$_POST[cuentap]','$_POST[valor]','S')";
						if (!mysqli_query($linkbd,$sqlr)){
							echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p> Ocurrió el siguiente problema:<br>
							<pre>
							</pre></center></td></tr></table>";
						}else{
							echo "<table><tr><td class='saludo1'><center><h2>Se ha almacenado con Exito</h2></center></td></tr></table>";
						}
					}else{
						echo "<table><tr><td class='saludo1'><center><H2>Falta informacion para Crear la Sancion</H2></center></td></tr></table>";
					}
				}
			?> 
		</form>
	</body>
</html>