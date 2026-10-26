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
    <tr>
      <td colspan="3" class="cinta">
        <a class="mgbt"><img src="imagenes/add2.png" title="Nuevo" /></a>
        <a class="mgbt"><img src="imagenes/guardad.png" title="Guardar" /></a>
        <a class="mgbt"><img src="imagenes/buscad.png" title="Buscar" /></a>
        <a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
        <a onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
        <a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
      </td>
    </tr>
  </table>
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