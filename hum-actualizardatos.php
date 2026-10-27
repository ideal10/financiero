<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
  <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
  <meta http-equiv="X-UA-Compatible" content="IE=9" />
  <title>:: IDEAL 10 - Gesti&oacute;n humana</title>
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
    //************* genera reporte ************
    //***************************************
    function guardar() {
      if (document.form2.vigencia.value != '' && document.form2.fecha.value != '' && document.form2.acuerdo.value != '') {
        if (confirm("Esta seguro de guardar")) {
          document.form2.oculto.value = 2;
          document.form2.submit();
        }
      } else {
        alert('Faltan datos para completar el registro');
        document.form2.fecha.focus();
        document.form2.fecha.select();
      }
    }

    function clasifica(formulario) {
      //document.form2.action="presu-recursos.php";
      document.form2.submit();
    }
  </script>
  <script src="css/calendario.js"></script>
  <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
  <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
  <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
  <?php titlepag(); ?>
</head>

<body>

  <span id="todastablas2"></span>
  <table>
    <tr>
      <script>
        barra_imagenes("hum");
      </script><?php cuadro_titulos(); ?>
    </tr>
    <tr><?php menu_desplegable("hum"); ?></tr>
  </table>
    <div class="bg-white group-btn p-1">
        <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nuevo</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
            </svg>
        </button>
        <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Guardar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
            </svg>
        </button>
        <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Buscar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
            </svg>
        </button>
        <button type="button" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
            </svg>
        </button>
    </div>
  <tr>
    <td colspan="3" class="tablaprin">
      <?php
      $vigencia = date(Y);
      $linkbd = conectar_bd();
      ?>
      <?php
      if (!$_POST['oculto']) {
        $fec = date("d/m/Y");
        $_POST['fecha'] = $fec;
        $_POST['vigencia'] = $vigencia;
        $_POST['valoradicion'] = 0;
        $_POST['valorreduccion'] = 0;
        $_POST['valortraslados'] = 0;
        $_POST['valor'] = 0;
      }
      ?>
      <form name="form2" method="post" action="">
        <table class="inicio" align="center" width="80%">
          <tr>
            <td class="titulos" colspan="2">.: Actualizar datos </td>
            <td class="cerrar"><a href="hum-principal.php">Cerrar</a></td>
          </tr>
          <tr>
            <td class="titulos2" colspan="1" style="width:50%;">Contabilidad</td>
            <td class="titulos2" colspan="1" style="width:50%;">Presupuesto</td>
          </tr>

          <tr>
            <td class="saludo1" colspan="1">
              <ol id="lista2">
                <li><a href="hum-liquidarnomina-regrabar.php">Aprobar nomina </a></li>
              </ol>
            </td>
            <td class="saludo1" colspan="1">
              <ol id="lista2">
                <li><a href="hum-liquidarnomina-reflejarppto.php">Aprobar nomina </a></li>
              </ol>
            </td>
          </tr>
        </table>
      </form>
      </table>
</body>

</html>