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
	error_reporting(E_ALL);
	ini_set('display_errors', '1');
	//*** verificar el username y el pass
	if (!isset($_SESSION["usuario"])){
		$users = $_POST['user'];
		$pass = $_POST['pass'];
		$sqlr = "
		SELECT T1.nom_usu, T2.nom_rol, T1.id_rol, T1.id_usu, T1.foto_usu, T1.usu_usu
		FROM usuarios AS T1
		INNER JOIN roles AS T2
		ON T1.id_rol = T2.id_rol
		WHERE T1.usu_usu = '$users' AND T1.pass_usu = '$pass' AND usuarios.est_usu = '1'";
		$res = mysqli_query($linkbd,$sqlr);
		while($r = mysqli_fetch_row($res)){
			$user = $r[0];
			$perf = $r[1];
			$niv = $r[2];
			$idusu = $r[3];
			$nick = $r[5];
			$dirfoto = $r[4];
		}
		if($user == ""){
			//login incorrecto 
			echo"<br><br><br><br><br><br><br><center><table border='1' cellpadding='0' cellspacing='0' bordercolor='#FFFFFF' width='50%'><tr bgcolor='#000066' colspan='1'><td><center><font color='#FFFFFF' face='Verdana, Arial, Helvetica, sans-serif' size='4' ><b>Contabilidad</b></font></center></td></tr>";
			echo "<TR bgcolor='#ffffff' colspan='1'><td>";
			die("<center><h3><font color='#FFFFFF' face='Verdana, Arial, Helvetica, sans-serif'>Error: Usuario o contraseña Incorrecta, para volver a intentarlo da <a href=principal.php >click aqui</a></font></h3></center></td></TR></table></center>");
		}else{
			//login correcto
			$_SESSION["usuario"] = array();
			$_SESSION["usuario"] = $user;
			$_SESSION["perfil"] = $perf;
			$_SESSION["idusuario"] = $idusu;
			$_SESSION["nickusu"] = $nick;
			$_SESSION["nivel"] = $niv;
			$_SESSION["linksetco"] = array();
			if($dirfoto == "") {$dirfoto="blanco.png";}
			$_SESSION["fotousuario"] = "fotos/".$dirfoto;
			//******************* menuss ************************
			$sqlr = "";
			$sqlr = "
			SELECT DISTINCT (T2.nom_opcion),T2.ruta_opcion,T2.niv_opcion,T2.comando
			FROM rol_priv AS T1
			INNER JOIN opciones AS T2
			ON T2.id_opcion = T1.id_opcion
			WHERE T1.id_rol = $niv
			GROUP BY (T2.nom_opcion), T2.ruta_opcion, T2.niv_opcion,T2.comando
			ORDER BY T2.orden";
			$linksetco[$x] = "";
			$res = mysqli_query($linkbd,$sqlr);
			while($roww = mysqli_fetch_row($res))
			{
				$_SESSION['linksetco'][$roww[2]].='<li><a onClick="location.href=\''.$roww[1].'\'" style="cursor:pointer;">'.$roww[0].'<span style="float:right">'.$roww[3].'</span></a></li>';
			}
		}
	}else{
		$_SESSION["linksetco"] = array();
		$niv = $_SESSION["nivel"];
		$sqlr = "
		SELECT  DISTINCT (T2.nom_opcion),T2.ruta_opcion,T2.niv_opcion,T2.comando
		FROM rol_priv AS T1
		INNER JOIN opciones AS T2
		ON T2.id_opcion = T1.id_opcion
		WHERE T1.id_rol = $niv AND T2.modulo=1
		GROUP BY (T2.nom_opcion),T2.ruta_opcion,T2.niv_opcion,T2.comando
		ORDER BY T2.orden";
		@$linksetco[$x] = "";
		$res = mysqli_query($linkbd,$sqlr);
		while($roww = mysqli_fetch_row($res)){
			@$_SESSION['linksetco'][$roww[2]].='<li><a onClick="location.href=\''.$roww[1].'\'" style="cursor:pointer;">'.$roww[0].'   <span style="float:right">'.$roww[3].'</span></a></li>';
		}
	}
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=9">
		<title>:: IDEAL 10 - Contabilidad</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="chat/css/chat.csss?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"  media="all"/>
		<link href="chat/css/screen.csss?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" media="all"/>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/funciones.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="chat/js/chat.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="jquery-1.11.0.min.js"></script> 
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("cont");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("cont");?></tr>
		</table>
		<div id="divchat" style="display:none;">
			<?php
				$sqlu = "SELECT id_usu, nom_usu FROM usuarios";
				$resu = mysqli_query($linkbd,$link);
				while($rowu = mysqli_fetch_array($resu))
				{
					$arrnom = explode(' ',$rowu[1]);
					$nomusu = trim($arrnom[0]);
					$nomusu = "'".$nomusu."'";
					$nomchat = trim($nomusu);
					echo'<table>
						<tr>
							<td class="lblchat">
								<a href="javascript:void(0)" onclick="javascript:chatWith('.$rowu[0].', '.$nomchat.')">'.strtoupper($rowu[1]).'</a>
							</td>
						</tr>
					</table>';
				}
			?>
		</div>
	</body>
</html>
