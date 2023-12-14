<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	sesion();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
	software();	
	//*** verificar el username y el pass
	if (!isset($_SESSION["usuario"])){
		$users = $_POST['user'];
		$pass = $_POST['pass'];
		$sqlr = "Select usuarios.nom_usu,roles.nom_rol, usuarios.id_rol, usuarios.id_usu, usuarios.foto_usu, usuarios.usu_usu from usuarios, roles where usuarios.usu_usu='$users' and usuarios.pass_usu='$pass' and usuarios.id_rol=roles.id_rol and usuarios.est_usu='1'";
		$res =mysqli_query($linkbd,$sqlr);
		while($r = mysqli_fetch_row($res)){
			$user = $r[0];
			$perf = $r[1];
			$niv = $r[2];
			$idusu = $r[3];
			$nick = $r[5];
			$dirfoto=$r[4];
		}
		if ($user == ""){
			//login incorrecto 
			echo"<br><br><br><br><br><br><br><center><table border='1' cellpadding='0' cellspacing='0' bordercolor='#FFFFFF' width='50%'><tr bgcolor='#000066' colspan='1'><td><center><font color='#FFFFFF' face='Verdana, Arial, Helvetica, sans-serif' size='4' ><b>Contabilidad</b></font></center></td></tr>";
			echo "<TR bgcolor='#F7E39C' colspan='1'><td>";
			die("<center><h3><font color='#FFFFFF' face='Verdana, Arial, Helvetica, sans-serif'>Error: Usuario o contrase�a Incorrecta, para volver a intentarlo da <a href=principal.php >click aqui</a></font></h3></center></td></TR></table></center>");
		}else{
   			//login correcto
			$_SESSION["usuario"] = array();
			$_SESSION["usuario"] = $user;
			$_SESSION["perfil"] = $perf;
			$_SESSION["idusuario"] = $idusu;
			$_SESSION["nickusu"] = $nick;
			$_SESSION["nivel"] = $niv;
			$_SESSION["linksette"] = array();
			if($dirfoto == ""){
				$dirfoto = "blanco.png";
			}
			$_SESSION["fotousuario"]="fotos/".$dirfoto;
   			//******************* menuss ************************
			$sqlr = "";
			$sqlr = "Select DISTINCT (opciones.nom_opcion),opciones.ruta_opcion, opciones.niv_opcion,opciones.comando from rol_priv, opciones where rol_priv.id_rol=$niv and opciones.id_opcion=rol_priv.id_opcion group by (opciones.nom_opcion), opciones.ruta_opcion, opciones.niv_opcion,opciones.comando order by opciones.orden";
			$linksette[$x] = "";
			$res = mysqli_query($linkbd,$sqlr);
			while($roww = mysqli_fetch_row($res)){
				$_SESSION['linksette'][$roww[2]].='<li> <a onClick="location.href=\''.$roww[1].'\'" style="cursor:pointer;">'.$roww[0].'  <span style="float:right">'.$roww[3].'</span></a></li>';
			}  
		}
	}else{
		$_SESSION["linksette"] = array();
		$niv = $_SESSION["nivel"];
		$sqlr = "";
		$sqlr = "Select DISTINCT (opciones.nom_opcion),opciones.ruta_opcion, opciones.niv_opcion,opciones.comando from rol_priv, opciones where rol_priv.id_rol=$niv and opciones.id_opcion=rol_priv.id_opcion and opciones.modulo=4 group by (opciones.nom_opcion), opciones.ruta_opcion, opciones.niv_opcion,opciones.comando order by opciones.orden";
		$linksette[$x] = "";
		$res = mysqli_query($linkbd,$sqlr);
		while($roww = mysqli_fetch_row($res)) {
			$_SESSION['linksette'][$roww[2]].='<li> <a onClick="location.href=\''.$roww[1].'\'" style="cursor:pointer;">'.$roww[0].'  <span style="float:right">'.$roww[3].'</span></a></li>';
		}
	}	
?>
<!DOCTYPE >
<html lang=es>
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("teso");?></tr>
		</table>
		<table width="50%" class="tablaprin" >
			<tr>
				<td>
					<?php
						$fecha = date("d/m/Y");
						preg_match( "/([0-9]{1,2})\/([0-9]{1,2})\/([0-9]{2,4})/", $fecha,$fechas);
						$fechaf = $fechas[3]."-".$fechas[2]."-".$fechas[1];
					?>
				</td>
			</tr>
		</table>  
	</body>
</html>