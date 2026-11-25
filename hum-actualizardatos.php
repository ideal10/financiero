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
  <title>IDEAL 10 SAS - Gestion humana</title>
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
  <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
  <?php titlepag(); ?>
</head>

<body>
  <div class="d-flex" style="height:100vh">
  <?php getTemplateLegacy('legacySidebar', ['modulo' => 'hum']); ?>
  <div class="w-100 content-display">
  <?php getTemplateLegacy('legacyHeader', ['modulo' => 'hum']); ?>

  <span id="todastablas2"></span>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex">
        <button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Agenda</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
            </svg>
        </button>
        <button type="button" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
            </svg>
        </button>
        <button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Duplicar pantalla</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
            </svg>
        </button>
    </div>
    	<?php getTemplateLegacy('legacyMenuSearch'); ?>
    </div>
  <tr>
    <td colspan="3" class="tablaprin">
      <?php
      $vigencia = date('Y');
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
  </div>
  </div>
</body>

</html>