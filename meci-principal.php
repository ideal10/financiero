<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require"comun.inc";
	require"funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
	if (!isset($_SESSION["usuario"]))
	{
		//*** verificar el username y el pass
		$users = $_POST['user'];
		$pass = $_POST['pass'];
		$sqlr = "Select usuarios.nom_usu,roles.nom_rol, usuarios.id_rol, usuarios.id_usu, usuarios.foto_usu, usuarios.usu_usu from usuarios, roles where usuarios.usu_usu='$users' and usuarios.pass_usu='$pass' and usuarios.id_rol=roles.id_rol and usuarios.est_usu='1'";
		$res = mysqli_query($linkbd,$sqlr);
		while($r = mysqli_fetch_row($res))
		{
			$user = $r[0];
			$perf = $r[1];
			$niv = $r[2];
			$idusu = $r[3];
			$nick = $r[5];
			$dirfoto = $r[4];
		}
		if ($user == "")
		{
			header("location: index2.php");
		}
		else
		{
			//login correcto
			//session_start();
			$_SESSION["usuario"] = array();
			$_SESSION["usuario"] = $user;
			$_SESSION["perfil"] = $perf;
			$_SESSION["idusuario"] = $idusu;
			$_SESSION["nickusu"] = $nick;
			$_SESSION["nivel"] = $niv;
			$_SESSION["linkset"] = array();
			if($dirfoto == "")
			{
				$dirfoto = "blanco.png";
			}
			$_SESSION["fotousuario"] = "fotos/".$dirfoto;
			//******************* menuss ************************
			$sqlr="Select DISTINCT (opciones.nom_opcion),opciones.ruta_opcion, opciones.niv_opcion,opciones.comando  from rol_priv, opciones where rol_priv.id_rol=$niv and opciones.id_opcion=rol_priv.id_opcion group by (opciones.nom_opcion), opciones.ruta_opcion, opciones.niv_opcion,opciones.comando  order by opciones.orden";
			$linkset[$x]="";
			$res = mysqli_query($linkbd,$sqlr);
			while($roww = mysqli_fetch_row($res))
			{
				$_SESSION['linkset'][$roww[2]].='<li> <a onClick="location.href=\''.$roww[1].'\'" style="cursor:pointer;">'.$roww[0].' <span style="float:right">'.$roww[3].'</span></a></li>';
			}
		}
	}
	else
	{
		$_SESSION["linkset"] = array();
		$niv = $_SESSION["nivel"];
		$sqlr = "";
		$sqlr = "Select DISTINCT (opciones.nom_opcion),opciones.ruta_opcion, opciones.niv_opcion,opciones.comando  from rol_priv, opciones where rol_priv.id_rol=$niv and opciones.id_opcion=rol_priv.id_opcion and opciones.modulo=7 group by (opciones.nom_opcion), opciones.ruta_opcion, opciones.niv_opcion,opciones.comando  order by opciones.orden";
		$linkset[$x]="";
		$res = mysqli_query($linkbd,$sqlr);
		while($roww = mysqli_fetch_row($res))
		{
			$_SESSION['linkset'][$roww[2]].='<li> <a onClick="location.href=\''.$roww[1].'\'" style="cursor:pointer;">'.$roww[0].' <span style="float:right">'.$roww[3].'</span></a></li>';
		}
	}
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=utf8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Spid - Calidad</title>
		<script>
			var linksets = new Array()
			var linkset2 = new Array()
			linksets = '<?php echo $_SESSION[linkset][0]; ?>';
			linkset2[0] = linksets;
			linksets = '<?php echo $_SESSION[linkset][1]; ?>';
			linkset2[1] = linksets
			linksets = '<?php echo $_SESSION[linkset][2]; ?>'
			linkset2[2] = linksets
			linksets = '<?php echo $_SESSION[linkset][3]; ?>'
			linkset2[3] = linksets
			linksets = '<?php echo $_SESSION[linkset][4]; ?>'
			linkset2[4] = linksets
		</script>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
        <link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js"></script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("meci");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("meci");?></tr>
		</table>
	</body>
</html>
