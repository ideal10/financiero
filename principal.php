<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require "funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	date_default_timezone_set("America/Bogota");
	$fec = date("d/m/Y");
	software();
	if (!isset($_SESSION['usuario'])){
		$sqlr = "SELECT * FROM parametros WHERE estado='S'";
		$res = mysqli_query($linkbd,$sqlr);
		while($r = mysqli_fetch_row($res)){$vigencia = $r[1];}
		//*** verificar el username y el pass
		$users = $_POST['user'];
		$pass = $_POST['pass'];
		$sqlr = "SELECT U.nom_usu, R.nom_rol, U.id_rol, U.id_usu, U.foto_usu, U.usu_usu, U.cc_usu FROM usuarios U, roles R WHERE U.usu_usu = '$users' AND U.pass_usu = '$pass' AND U.id_rol = R.id_rol AND U.est_usu='1'";
		$res = mysqli_query($linkbd,$sqlr);
		while($r = mysqli_fetch_row($res)){
			$user = $r[0];
			$perf = $r[1];
			$niv = $r[2];
			$idusu = $r[3];
			$nick = $r[5];
			$dirfoto = $r[4];
			$cedusu = $r[6];
		}
		if ($user == ""){
			//login incorrecto
			echo"<br><br><br><br><br><br><br><center><table border='1' cellpadding='0' cellspacing='0' bordercolor='#FFFFFF' width='50%'><tr bgcolor='#000066' colspan='1'><td><center><font color='#FFFFFF' face='Verdana, Arial, Helvetica, sans-serif' size='4' ><b>IDEAL 10</b></font></center></td></tr>";
			echo "<TR bgcolor='#99bbcc' colspan='1'><td>";
			die("<center><h3><font color='#FFFFFF' face='Verdana, Arial, Helvetica, sans-serif'>Error: Usuario o Contrase&ntilde;a Incorrecta, para volver a intentarlo da <a href=index.php >click aqui</a></font></h3></center></td></TR></table></center>");
		}else{
			//login correcto
			$_SESSION['vigencia'] = $vigencia;
			$_SESSION['usuario'] = array();
			$_SESSION['usuario'] = $user;
			$_SESSION['perfil'] = $perf;
			$_SESSION['idusuario'] = $idusu;
			$_SESSION['nickusu'] = $nick;
			$_SESSION['cedulausu'] = $cedusu;
			$_SESSION['nivel'] = $niv;
			$_SESSION['linkmod'] = array();
			if($dirfoto == ""){
				$_SESSION['fotousuario'] = "imagenes/usuario_on.png"; 
			}else{
				$_SESSION["fotousuario"] = "informacion/fotos_usuarios/$dirfoto";
			}
			$corresmensaje = "1";
			$sqlr = "SELECT * FROM usuarios_privilegios WHERE id_usu='$idusu'";
			$row = mysqli_fetch_row(mysqli_query($linkbd,$sqlr));
			//$_SESSION["prcrear"]=$row[1];
			//$_SESSION["preditar"]=$row[2];
			//$_SESSION["prdesactivar"]=$row[3];
			//$_SESSION["preliminar"]=$row[4];
			$_SESSION['prcrear'] = 1;
			$_SESSION['preditar'] = 1;
			$_SESSION['prdesactivar'] = 1;
			$_SESSION['preliminar'] = 1;
			$sqlr = "SELECT valor_inicial, valor_final, descripcion_valor FROM dominios WHERE nombre_dominio='SEPARADOR_NUMERICO'";
			$row = mysqli_fetch_row(mysqli_query($linkbd,$sqlr));
			if($row[0]!=''){
				$_SESSION['spdecimal'] = $row[0];
			}else{
				$_SESSION['spdecimal']= '.';
			}
			if($row[1]!=''){
				$_SESSION['spmillares'] = $row[1];
			}else{
				$_SESSION['spmillares'] = ',';
			}
			if($row[2]!=''){
				$_SESSION['ndecimales'] = $row[2];
			}
			else{
				$_SESSION['ndecimales'] = 2;
			}
			//******************* menuss ************************
			//***** NUEVO REVISION DE LOS MODULOS ***************
			$sqlr = "SELECT DISTINCT (modulos.nombre),modulos.id_modulo,modulos.libre FROM modulos, modulo_rol WHERE modulo_rol.id_rol = $niv AND modulos.id_modulo = modulo_rol.id_modulo GROUP BY (modulos.nombre),modulos.id_modulo,modulos.libre ORDER BY modulos.id_modulo";
			$res = mysqli_query($linkbd,$sqlr);
			while($roww = mysqli_fetch_row($res)){ 
				$_SESSION['linkmod'][$roww[1]].=$roww[2];
			}
			//verificació de tipo de caracteres
			$sqlr="SELECT valor_inicial, valor_final FROM dominios WHERE nombre_dominio='TIPO_CARACTER_VERPHP'";
			$row = mysqli_fetch_row(mysqli_query($linkbd,$sqlr));
			$_SESSION['VERCARPHPINI'] = $row[0];
			$_SESSION['VERCARPHPFIN'] = $row[1];
			$sqlr = "SELECT valor_inicial, valor_final FROM dominios WHERE nombre_dominio='TIPO_CARACTER_VERPDF'";
			$row = mysqli_fetch_row(mysqli_query($linkbd,$sqlr));
			$_SESSION['VERCARPDFINI'] = $row[0];
			$_SESSION['VERCARPDFFIN'] = $row[1];
			//crear y borrar tabla """temporal"""
			$datin = datosiniciales();
			$hoy = getdate();
			$auxtablatemporal1 = "usr_session_".$hoy['year'];
			$auxtablatemporal2 = "usr_session_".$hoy['year'].$hoy['mon'].$hoy['mday'];
			$_SESSION['tablatemporal'] = $auxtablatemporal2."_".$hoy['hours'].$hoy['minutes'].$hoy['seconds'];
			if($auxtablatemporal1 != '' && $auxtablatemporal2 != ''){
				$sqlr = "SELECT CONCAT('DROP TABLE ' , GROUP_CONCAT(table_name),';') FROM information_schema.tables WHERE table_schema = '$datin[0]' AND table_name LIKE '$auxtablatemporal1%' AND NOT table_name LIKE '$auxtablatemporal2%'";
				$row = mysqli_fetch_row(mysqli_query($linkbd,$sqlr));
				$sqlrdel = $row[0];
				mysqli_query($linkbd,$sqlr);
			}
			//registro log
			$accion = "USUARIO INICIA SESION EN EL SISTEMA";
			$origen = getUserIpAddr();
			generaLogs($_SESSION['nickusu'],'PRI','V',$accion,$origen);
		}
	}
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<meta name="viewport" content="user-scalable=no">
		<title>:: FINANCIERO</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<style>
			body	{
				background:url("imagenes/FONDOAGUA-NEW-1.jpg?<?php echo date('d_m_Y_h_i_s');?>");
				background-size:cover !important;
				margin: 0 !important;
			}
			.damascus-button {
				font-family:'Franklin Gothic Medium', 'Arial Narrow', Arial, sans-serif;
				background-image: url('imagenes/botoninicio.png');
				background-repeat: no-repeat;
				background-size:auto;
				border: none;
				color: #f5f5f5;
				width: 100%;
				height: 100%;
				padding: 19px 20px;
				font-size: 22px;
				text-align: center;
				text-decoration: none;
				display: inline-block;
				box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.3);
				transition: opacity 0.3s ease;
				border: 3px solid #555;
				border-radius: 10px;
				box-shadow: 0px 0px 4px #888;
				text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.8);
				font-weight: bold;
				cursor: pointer;
			}
			.damascus-button:hover {
			opacity: 0.5;
			}
			.damascus-button {
			animation: damascus-animation 10s linear infinite;
			}
			.damascus-button2 {
				font-family:'Franklin Gothic Medium', 'Arial Narrow', Arial, sans-serif;
				background-image: url('imagenes/botoninicio.png');
				background-repeat: no-repeat;
				background-size:auto;
				border: none;
				color: #f5f5f5;
				width: 100%;
				height: 100%;
				padding: 6px 20px;
				font-size: 22px;
				text-align: center;
				text-decoration: none;
				display: inline-block;
				box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.3);
				transition: opacity 0.3s ease;
				border: 3px solid #555;
				border-radius: 10px;
				box-shadow: 0px 0px 4px #888;
				text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.8);
				font-weight: bold;
				cursor: pointer;
			}
			.damascus-button2:hover {
			opacity: 0.5;
			}
			.damascus-button2 {
			animation: damascus-animation 10s linear infinite;
			}
			.contenedor {
				display: flex;
				justify-content: center;
				align-items: center;
				height: 100vh;
			}
			.float-button {
				position: fixed;
				right: 10px; 
				bottom: 10px; 
				transition: all 0.2s ease-in 0s;
				z-index: 9999;
				cursor: pointer;
			}
			.float-button:hover {
				right: 10px;
				bottom: 10px;
			}
			.fab {
			background: url('imagenes/infointeres06.jpeg') no-repeat center;
			background-size: cover;
			width: 150px;
			height: 150px;
			border-radius: 50%;
			border: none;
			outline: none;
			box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
			transition: transform 0.3s ease-in-out;
			cursor: pointer;
			}
			.plus {
			font-size: 36px;
			color: white;
			line-height: 70px;
			margin-left: 22px;
			}
			.fab:hover {
				opacity: 1;
				transform: translateX(0);
			}
			.fab:hover {
				transform: scale(1.2);
			}

		</style>
		<script type="text/javascript" src="css/programas.js"></script>
		<script type="text/javascript" src="funcioneshf.js"></script>
		<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
		<script type="text/javascript" src="JQuery/jquery.ripples.js"></script>
		<script>$(document).ready(function(){$('body').ripples({resolution: 512,dropRadius: 10,perturbance: 0.04});});</script>
		<script language="javascript">
			var infecha= new Array();
			var idtarea= new Array();
			var tiptarea= new Array();
			var pagtarea= new Array();
			var inhorain= new Array();
			var inevento= new Array();
			var indescripc=new Array();
			var inprioridad= new Array();
			var colorprio= new Array();
			var contarmen=0;
			var ainfecha= new Array();
			var ainhorain= new Array();
			var ainevento= new Array();
			var aindescripc=new Array();
			var ainprioridad= new Array();
			var acolorprio= new Array();
			var acontarmen=0;
			var infid=new Array();
			var inftitulos=new Array();
			var infcontarmen=0;
			var idgeneral;
			var idgeneral;
			function detenermar(marqid){
				document.getElementById(marqid).scrollAmount=0;
			}
			function arrancarmar(marqid){
				document.getElementById(marqid).scrollAmount=2;
			}
			function despliegamodal(_valor){
				document.getElementById("bgventanamodal").style.visibility=_valor;
			}
			function despliegamodalm(_valor,mensa){
				document.getElementById("bgventanamodalm").style.visibility=_valor;
				if(_valor=="hidden"){
					document.getElementById('ventanam').src="";
				}else{
					document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;
				}
			}
			function tipopresupuesto(_valor){
				document.getElementById("bgventanamodalm").style.visibility=_valor;
				if(_valor=="hidden"){
					document.getElementById('ventanam').src="";
				}else{
					document.getElementById('ventanam').src="ventana-tipopresupuesto.php";
				}
			}
			function presupuesto_normal(){
				if(document.getElementById('npresupuesto').value!=''){
					location.href=document.getElementById('npresupuesto').value;
				}
			}
			function presupuesto_ccpet(){
				if(document.getElementById('npresupuestoccpet').value!=''){
					location.href=document.getElementById('npresupuestoccpet').value;
				}
			}
			function irpagina(){
				window.open('https://ideal-10.com/web/index.php/enlaces-de-interes', '_blank');
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<div class="float-button" onclick="irpagina();">
			<button class="fab" title="Información de Interés" ></button>
		</div>
		<div class="contenedor">
			<table class="tablaprin" >
				<tr>
					<td><img src="imagenes/FONDO-1.png" style="width:100%; height:280px; opacity: 0.5;border-radius: 10px;"/></td>
					<td style="width: 60%;">
						<table style="width: 100%;">
							<tr>
								<td style="width: 33%;"><button class="damascus-button" onclick="window.location.href='<?php echo $_SESSION['linkmod'][1];?>'">Contabilidad</button></td>
								<td style="width: 33%;"><button class="damascus-button" onclick="window.location.href='<?php echo $_SESSION['linkmod'][8];?>'">Contratación</button></td>
								<td style="width: 33%;"><button class="damascus-button" onclick="window.location.href='<?php echo $_SESSION['linkmod'][2];?>'">Gestión Humana</button></td>
							</tr>
							<tr>
								<td><button class="damascus-button2" onclick="window.location.href='<?php echo $_SESSION['linkmod'][9];?>'">Planeación Estratégica</button></td>
								<td><button class="damascus-button" onClick="tipopresupuesto('visible');">Presupuesto</button></td>
								<td><button class="damascus-button" onclick="window.location.href='<?php echo $_SESSION['linkmod'][7];?>'">Herramientas MIPG</button></td>
							</tr>
							<tr>
								<td><button class="damascus-button" onclick="window.location.href='<?php echo $_SESSION['linkmod'][4];?>'">Tesorería</button></td>
								<td><button class="damascus-button" onclick="window.location.href='<?php echo $_SESSION['linkmod'][6];?>'">Control de Activos</button></td>
								<td><button class="damascus-button" onclick="window.location.href='<?php echo $_SESSION['linkmod'][5];?>'">Almacén</button></td>
							</tr>
							<tr>
								<td><button class="damascus-button" onclick="window.location.href='<?php echo $_SESSION['linkmod'][10];?>'">Servicios Públicos</button></td>
								<td><button class="damascus-button" onclick="window.location.href='<?php echo $_SESSION['linkmod'][0];?>'">Administración</button></td>
								<td><button class="damascus-button" onclick="window.location.href='index2.php'">Salir</button></td>
							</tr>
						</table>
					</td>
				</tr>
				<input type="hidden" name="npresupuesto" id="npresupuesto" value="<?php echo @ $_SESSION['linkmod'][3];?>"/>
				<input type="hidden" name="npresupuestoccpet" id="npresupuestoccpet" value="<?php echo @ $_SESSION['linkmod'][11];?>"/>
				<tr>
					<td valign="top" colspan="2">
					<div  class="inicio" style=" width:99.2%; height:10%;" ><img src="imagenes/Principalideal.png" alt="informacion digital estrategica administrativa en linea" style=" width:55%; height:100%;">
							<?php
							echo "<label class='saludo1' style='float:right; margin-top:3px; vertical-align:central; margin-bottom:0px;'>:::: ".vigencia_usuarios($_SESSION['cedulausu'])." <img src='imagenes\confirm.png'> ::::</label>";
							?>
							<li style="vertical-align:bottom; line-height: 25px; float:right" ><a href="#">Ir a: <input id="atajos" name="atajos" type="search" size="11" placeholder="Digite atajo..." onKeyPress="if(validateEnter(event) == true) {abriratajo(this.value)}"></a></li>
						</div>
					</td>
				</tr>
				<?php //***Tareas***
					$sqlr="SELECT fechasig,codigo,codradicacion,proceso,tipot FROM planacresponsables WHERE estado='AN' AND usuariocon = '".$_SESSION['cedulausu']."' ORDER BY codigo ASC;";
					if($res=mysqli_query($linkbd,$sqlr)){
						while ($rowEmp = mysqli_fetch_row($res)){
							$fechamen = $rowEmp[0];
							$rescod = $rowEmp[1]-1;
							$idtarea = $rowEmp[1];
							$idpag = $rowEmp[2];
							$tipotarea = $rowEmp[4];
							$desevento = $rowEmp[3];
							echo"
							<script>
							{
								infecha[contarmen] = '$fechamen';
								indescripc[contarmen] ='$desevento';
								idtarea[contarmen] = '$idtarea';
								pagtarea[contarmen] = '$idpag';
								tiptarea[contarmen] = '$tipotarea';
								contarmen++;
							}
							</script>";
						}
					}
					$sqlr = "SELECT * FROM agenda WHERE fechaevento>=CURDATE() AND usrecibe='".$_SESSION['cedulausu']."'";
					$res = mysqli_query($linkbd,$sqlr);
					while ($rowEmp = mysqli_fetch_assoc($res)){
						$fechamen = $rowEmp['fechaevento'];
						$fechven = $rowEmp['horainicial'];
						$nomeven = $rowEmp['evento'];
						$desevento = $rowEmp['descripcion'];
						$prioeven = $rowEmp['prioridad'];
						$sqlr3 = "SELECT descripcion_valor FROM dominios WHERE nombre_dominio='TIPO_EVENTO_AG' AND valor_inicial='$nomeven'";
						$res3 = mysqli_query($linkbd,$sqlr3);
						$temensa = mysqli_fetch_assoc($res3);
						$texmensaje = $temensa['descripcion_valor'];
						$sqlr2 = "SELECT valor_final FROM dominios WHERE nombre_dominio='PRIORIDAD_EVENTOS_AG' AND valor_inicial='$prioeven'";
						$res2 = mysqli_query($linkbd,$sqlr2);
						$colmensa = mysqli_fetch_assoc($res2);
						$colorevento = $colmensa['valor_final'];
						echo"
						<script>
						{
							ainfecha[acontarmen]= '$fechamen';
							ainhorain[acontarmen]= '$fechven';
							ainevento[acontarmen]= '$texmensaje';
							aindescripc[acontarmen]='$desevento';
							ainprioridad[acontarmen]= '$prioeven';
							acolorprio[acontarmen]='$colorevento';
							acontarmen++;
						}
						</script>";
					}
					$fec = date("Y-m-d");
					$sqlr = "SELECT * FROM infor_interes WHERE '$fec' BETWEEN fecha_inicio AND fecha_fin AND estado='S'";
					$res = mysqli_query($linkbd,$sqlr);
					while ($rowEmp = mysqli_fetch_assoc($res)){
						$infoid = $rowEmp['indices'];
						$infotitulos = $rowEmp['titulos'];
						echo"
						<script>
						{
							infid[infcontarmen]= '$infoid';
							inftitulos[infcontarmen]= '$infotitulos';
							infcontarmen++;
						}
						</script>";
					}
				?>
				<tr>
					<td colspan="2">
						<table class="inicio" style=" width:99%;">
							<tr>
								<td>
									<div class="cmarquesina" >
										<img src="imagenes\tareas.png">
										<a href="plan-actareasbusca" style="font-size:13px; font-weight:normal; background-color: #990; color:#FFF; font-weight:bold; font-family: Tahoma, Geneva, sans-serif" >::: TAREAS IDEAL 10::: </a>
										<label class="etiq1">(<script>document.write(contarmen);</script>)</label><br>
										<marquee  id="cmarquesina"  direction="up" scrollamount="2" scrolldelay="100" height="60">
											<script>
												for(var xx=0;xx<contarmen;xx++){
													document.write('<div class="mmensajes"><a class="letmar" id="letmar" href="#" onClick="mypop=window.open(\'plan-actareasresponder.php?idradicado='+pagtarea[xx]+'&idresponsable='+idtarea[xx]+'&tipoe=AN&tiporad='+tiptarea[xx]+'\',\'\',\'\');mypop.focus();" onMouseOver="document.getElementById(\'cmarquesina\').stop()" onMouseOut="document.getElementById(\'cmarquesina\').start()"><label>:&middot </label>'+infecha[xx]+'<label> &middot:</label><br><label style="font-size:12px; font-weight: normal;" >&nbsp;&nbsp;&nbsp;'+indescripc[xx].substring(0,100)+'...(ver mas)</label></a></div><br>');
												}
											</script>
										</marquee>
									</div>
								</td>
								<td>
									<div class="cmarquesina">
										<img src="imagenes\agenda.png">
										<a href="plan-agenda?pagini=principal.php" style="font-size:13px; font-weight:normal; background-color: #39F;color:#FFF; font-weight:bold; font-family: Tahoma, Geneva, sans-serif">::: AGENDA IDEAL 10 ::: </a>
										<label class="etiq1">(<script>document.write(acontarmen);</script>)</label>
										<marquee  id="cmarquesina2"  direction="up" scrollamount="2" scrolldelay="100" height="60" onMouseOut="arrancarmar(this.id);" onMouseMove="detenermar(this.id);">
											<script>
												for(var xx=0;xx<acontarmen;xx++){
													document.write('<div class="mmensajes"><a class="letmar" id="letmar" href="#" onClick="mypop=window.open(\'plan-agenda.php?pagini=principal.php&fechamen='+ainfecha[xx]+'\',\'\',\'\');mypop.focus();" onMouseOver="document.getElementById(\'cmarquesina2\').stop()" onMouseOut="document.getElementById(\'cmarquesina2\').start()"><label style="color:'+acolorprio[xx]+'">:&middot </label>'+ainfecha[xx]+' - '+ainevento[xx]+'<label style="color:'+acolorprio[xx]+'"> &middot:</label><br><label style="font-size:12px; font-weight: normal;" >&nbsp;&nbsp;&nbsp;'+aindescripc[xx].substring(0,20)+'...(ver mas)</label></a></div><br>');
												}
											</script>
										</marquee>
									</div>
								</td>
								<td>
									<div class="cmarquesina"><img src="imagenes\infoma.png">
										<a href="#" style="font-size:13px; font-weight:normal; background-color: #F90; color:#FFF; font-weight:bold; font-family: Tahoma, Geneva, sans-serif">::: PUBLICACIONES IDEAL 10 :::</a>
										<label class="etiq1">(<script>document.write(infcontarmen);</script>)</label><br>
										<marquee  id="cmarquesina3"  direction="up" scrollamount="2" scrolldelay="100" height="60" onMouseOut="arrancarmar(this.id);" onMouseMove="detenermar(this.id);">
											<script>
												for(var xx=0;xx<infcontarmen;xx++){
													document.write('<div class="mmensajes"><a class="letmar"  href="#" id="letmar"  onClick="document.nuevomen.idoculto.value='+infid[xx]+'; cargarpagina(); despliegamodal(\'visible\');"  onMouseOver="document.getElementById(\'cmarquesina3\').stop()" onMouseOut="document.getElementById(\'cmarquesina3\').start()"><label>:&middot </label>'+inftitulos[xx]+'<label> &middot:</label><br></a></div><br>');
												}
											</script>
										</marquee>
									</div>
								</td>
							</tr>
						</table>
					</td>
				</tr>
			</table>
		</div>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden; border-radius:5px;"></IFRAME>
			</div>
		</div>
		<form id="nuevomen" name="nuevomen" method="post">
		<div id="bgventanamodal">
			<div id="ventanamodal">
				<a href="javascript:despliegamodal('hidden');" style="position: absolute; left: 810px; top: 8px; z-index: 100;"><img src="imagenes/exit.png" alt="cerrar" width=27 height=27>Cerrar</a>
				<input id="idoculto" name="idoculto" type="hidden" value="<?php echo @$_POST['idoculto']?>"/>
				<div id="formdesplegable">
					<script>
						function cargarpagina(){
							document.getElementById('formdesplegable').innerHTML=('<IFRAME src="plan-mostrainformacion.php?idinfo='+document.nuevomen.idoculto.value+'" name="otras" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana1" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>');
						}
					</script>
				</div>
			</div>
		</div>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
				</IFRAME>
			</div>
		</div>
		<script>
			document.getElementById("atajos").focus();
		</script>
		</form>
	</body>
</html>
