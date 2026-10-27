<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
  <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
  <meta http-equiv="X-UA-Compatible" content="IE=9" />
  <title>:: SPID - Tesoreria</title>
  <link href="css/css2.css" rel="stylesheet" type="text/css" />
  <link href="css/css3.css" rel="stylesheet" type="text/css" />
  <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
  <script>
    //************* ver reporte ************
    //***************************************
    function verep(idfac) {
      document.form1.oculto.value = idfac;
      document.form1.submit();
    }
    //************* genera reporte ************
    //***************************************
    function genrep(idfac) {
      document.form2.oculto.value = idfac;
      document.form2.submit();
    }
  </script>
  <?php titlepag(); ?>
</head>

<body>

  <span id="todastablas2"></span>
  <table>
    <tr>
      <script>
        barra_imagenes("teso");
      </script><?php cuadro_titulos(); ?>
    </tr>
    <tr><?php menu_desplegable("teso"); ?></tr>
  </table>
    <div class="bg-white group-btn p-1">
        <button type="button" onclick="location.href='teso-actividades_fijo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nuevo</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
            </svg>
        </button>
        <button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Guardar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
            </svg>
        </button>
        <button type="button" onclick="location.href='teso-buscaactividades_fijo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Buscar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
            </svg>
        </button>
        <button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
            </svg>
        </button>
    </div>
  <form name="form2" method="post" action="teso-actividades_fijo.php">
    <table class="inicio" align="center">
      <tr>
        <td class="titulos" colspan="6">.: Agregar Actividad Valor Fijo</td>
        <td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
      </tr>
      <tr>
        <td class="saludo1">.: Codigo:
        </td>
        <td><input name="codigo" type="text" value="<?php echo $_POST['codigo'] ?>" maxlength="2" size="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)">
        </td>
        <td class="saludo1">.: Nombre Actividad:
        </td>
        <td><input name="nombre" type="text" value="<?php echo $_POST['nombre'] ?>" size="80" onKeyUp="return tabular(event,this)">
        </td>
        <td class="saludo1">.: Valor:
        </td>
        <td><input name="porcentaje" id="porcentaje" type="text" value="<?php echo $_POST['porcentaje'] ?>"><input type="hidden" value="1" name="oculto">
        </td>
      </tr>
      <tr>
        <td></td>
      </tr>
    </table>
  </form>
  <?php
  $oculto = $_POST['oculto'];
  if ($_POST['oculto']) {
    $linkbd = conectar_bd();
    if ($_POST['nombre'] != "") {
      $nr = "1";
      $sqlr = "INSERT INTO codigosciiu_fijos (codigo,nombre,porcentaje)VALUES ('$_POST[codigo]','" . ($_POST['nombre']) . "', $_POST[porcentaje])";
      //echo "sqlr:".$sqlr;
      if (!mysql_query($sqlr, $linkbd)) {
        echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
        //	 $e =mysql_error($respquery);
        echo "Ocurri� el siguiente problema:<br>";
        //echo htmlentities($e['message']);
        echo "<pre>";
        ///echo htmlentities($e['sqltext']);
        // printf("\n%".($e['offset']+1)."s", "^");
        echo "</pre></center></td></tr></table>";
      } else {
        echo "<table><tr><td class='saludo1'><center><h2>Se ha almacenado con Exito</h2></center></td></tr></table>";
      }
    } else {
      echo "<table><tr><td class='saludo1'><center>Falta informacion para Crear La Actividad</center></td></tr></table>";
    }
  }
  ?>
</body>

</html>