<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
$linkbd = conectar_bd();
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html" />
  <meta http-equiv="X-UA-Compatible" content="IE=9" />
  <title>IDEAL 10 SAS - Tesoreria</title>

  <script>
    //************* ver reporte ************
    //***************************************
    function verep(idfac) {
      document.form1.oculto.value = idfac;
      document.form1.submit();
    }
  </script>
  <script>
    //************* genera reporte ************
    //***************************************
    function genrep(idfac) {
      document.form2.oculto.value = idfac;
      document.form2.submit();
    }
  </script>
  <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
  <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
  <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
  <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
  <script>
    function iratras(scrtop, numpag, limreg) {
      var idcta = document.getElementById('codigo').value;
      location.href = "teso-buscaactividades_fijo.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg;
    }
  </script>
  <?php titlepag(); ?>
</head>

<body>
  <div class="d-flex" style="height:100vh">
  <?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
  <div class="w-100 content-display">
  <?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

  <span id="todastablas2"></span>
  <?php
  $numpag = $_GET['numpag'];
  $limreg = $_GET['limreg'];
  $scrtop = 26 * (int) $totreg;
  ?>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex">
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
        <button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
            <span>Atrás</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
            </svg>
        </button>
    </div>
    	<?php getTemplateLegacy('legacyMenuSearch'); ?>
    </div>
  <tr>
    <td colspan="3" class="tablaprin">
      <?php
      if (!$_POST['oculto']) {
        $linkbd = conectar_bd();
        $sqlr = "Select *from codigosciiu_fijos where codigo='$_GET[idtipocom]'";
        $res = mysql_query($sqlr, $linkbd);
        //echo $sqlr;
        while ($row = mysql_fetch_row($res)) {
          $_POST['codigo'] = $row[0];
          $_POST['nombre'] = $row[1];
          $_POST['porcentaje'] = $row[2];
        }
      }
      ?>
      <form name="form2" method="post" action="teso-editaactividades_fijo.php">
        <table class="inicio" align="center">
          <tr>
            <td class="titulos" colspan="5">.: Editar Actividades Valor Fijo</td>
            <td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
          </tr>
          <tr>
            <td>Codigo:
            </td>
            <td><input name="codigo" id="codigo" type="text" value="<?php echo $_POST['codigo'] ?>" size="2" maxlength="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)">
            </td>
            <td>Nombre:
            </td>
            <td><input name="nombre" type="text" value="<?php echo $_POST['nombre'] ?>" size="80" onKeyUp="return tabular(event,this)">
            </td>
            <td>Activo:
            </td>
            <td><input name="porcentaje" id="porcentaje" type="text" value="<?php echo $_POST['porcentaje'] ?>"> <input name="oculto" type="hidden" value="1"> <input name="idcomp" type="hidden" value="<?php echo $_POST['idcomp'] ?>"> </td>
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
          $sqlr = "update codigosciiu_fijos set nombre='" . $_POST['nombre'] . "',porcentaje=$_POST[porcentaje],codigo='$_POST[codigo]' where codigo='$_POST[codigo]'";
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
            echo "<table><tr><td class='saludo1'><center><h2>Se ha actualizado con Exito</h2></center></td></tr></table>";
          }
        } else {
          echo "<table><tr><td class='saludo1'><center><H2>Falta informacion para Crear el Comprobante</H2></center></td></tr></table>";
        }
      }
      ?>
    </td>
  </tr>
  <tr>
    <td></td>
  </tr>
  </table>
  </div>
  </div>
</body>

</html>