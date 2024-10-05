<!--V 1.0 24/02/2015-->
<?php
require "comun.inc";
require "funciones.inc";
session_start();
cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
$link=conectar_v7();
if (!isset($_SESSION["usuario"]))
{
 //*** verificar el username y el pass
 $users=$_POST['user'];
 $pass=$_POST['pass'];
  $sqlr="Select usuarios.nom_usu,roles.nom_rol, usuarios.id_rol, usuarios.id_usu, usuarios.foto_usu, usuarios.usu_usu from usuarios, roles where usuarios.usu_usu='$users' and usuarios.pass_usu='$pass' and usuarios.id_rol=roles.id_rol and usuarios.est_usu='1'";
//echo $sqlr;
 $res=mysqli_query($link,$sqlr);
	while($r=mysqli_fetch_row($res))
	{
 	$user=$r[0];
    $perf=$r[1];
    $niv=$r[2];
 	$idusu=$r[3];
	$nick=$r[5];
	$dirfoto=$r[4];
 	}
if ($user == "")
  {
    header("location: index2.php");
  }
else
  {
   //login correcto
//   session_start();
   $_SESSION["usuario"]=array();
     //session_register("usuario");
   //$usuario=array();
   $_SESSION["usuario"]=$user;
   $_SESSION["perfil"]=$perf;
   $_SESSION["idusuario"]=$idusu;
      $_SESSION["nickusu"]=$nick;
   //session_register("perfil");
   //$perfil="";
   //$perfil=$perf;
   $_SESSION["nivel"]=$niv;
   //session_register("nivel");
   //$nivel="";
   //$nivel=$niv;
//   $niv=$_SESSION["nivel"];
   $_SESSION["linksetac"]=array();
   if($dirfoto=="")
   {
   	$dirfoto="blanco.png";
	}
	$_SESSION["fotousuario"]="fotos/".$dirfoto;
   //******************* menuss ************************
  	  $sqlr="";
   $sqlr="Select DISTINCT (opciones.nom_opcion),opciones.ruta_opcion, opciones.niv_opcion,opciones.comando from rol_priv, opciones where rol_priv.id_rol=$niv and opciones.id_opcion=rol_priv.id_opcion group by (opciones.nom_opcion), opciones.ruta_opcion, opciones.niv_opcion,opciones.comando order by opciones.orden";

    $linksetac[$x]="";
	 $res=mysqli_query($link,$sqlr);
	while($roww=mysqli_fetch_row($res))
    {
	 $_SESSION['linksetac'][$roww[2]].='<li> <a onClick="location.href=\''.$roww[1].'\'" style="cursor:pointer;">'.$roww[0].' <span style="float:right">'.$roww[3].'</span></a></li>';
	}
 }
}
else
 {
    $_SESSION["linksetac"]=array();
    $niv=$_SESSION["nivel"];
  $sqlr="";
   $sqlr="Select DISTINCT (opciones.nom_opcion),opciones.ruta_opcion, opciones.niv_opcion,opciones.comando from rol_priv, opciones where rol_priv.id_rol=$niv and opciones.id_opcion=rol_priv.id_opcion and opciones.modulo='6' group by (opciones.nom_opcion), opciones.ruta_opcion, opciones.niv_opcion,opciones.comando order by opciones.orden";
//  echo "sql=".$sqlr;
    $linksetac[$x]="";
	 $res=mysqli_query($link,$sqlr);
	while($roww=mysqli_fetch_row($res))
    {
	 $_SESSION['linksetac'][$roww[2]].='<li> <a onClick="location.href=\''.$roww[1].'\'" style="cursor:pointer;">'.$roww[0].' <span style="float:right">'.$roww[3].'</span></a></li>';
//	 echo "<br>".$_SESSION[linkset][$roww[2]];
	}
 }
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
        <title>:: IDEAL 10 - Control de activos</title>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
        <link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/programas.js"></script>
		<?php titlepag();?>
</head>
<body>
<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
<span id="todastablas2"></span>
<table>
   		<tr><script>barra_imagenes("acti");</script><?php cuadro_titulos();?></tr>
    	<tr><?php menu_desplegable("acti");?></tr>
	</table>
</body>
</html>
