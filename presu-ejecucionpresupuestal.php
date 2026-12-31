<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
//V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
  <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
  <meta http-equiv="X-UA-Compatible" content="IE=9" />
  <title>IDEAL 10 - Presupuesto</title>
  <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
  <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
  <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
  <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
  <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
  <?php titlepag(); ?>
</head>
<style>

</style>

<body>
  <div class="d-flex" style="height:100vh">
  <?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
  <div class="w-100 content-display">
  <?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

  <span id="todastablas2"></span>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex">
        <button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
            </svg>
        </button>
    </div>
    	<?php getTemplateLegacy('legacyMenuSearch'); ?>
    </div>
  <form name="form2" method="post" action="">
    <table class="inicio">
      <tr>
        <td class="titulos" colspan="2">.: Ejecuci&oacute;n Presupuestal </td>
        <td class="cerrar" style="width:7%;"><a href="presu-principal.php">&nbsp;Cerrar</a></td>
      </tr>
      <td style="background-repeat:no-repeat; background-position:center;">
        <ol id="lista2">
          <li onClick="location.href='presu-ejecucioningresos.php'" style="cursor:pointer;">Ejecuci&oacute;n presupuesto ingresos</li>
          <li onClick="location.href='presu-ejecuciongastos.php'" style="cursor:pointer;">Ejecuci&oacute;n presupuesto gastos</li>
          <li onClick="location.href='presu-auxiliarcuentaingresos.php'" style="cursor:pointer;">Ejecuci&oacute;n por cuentas de ingresos</li>
          <li onClick="location.href='presu-auxiliarcuentagastos.php'" style="cursor:pointer;">Ejecuci&oacute;n por cuentas de gastos vertical</li>
          <li onClick="location.href='presu-informecomprobantes.php'" style="cursor:pointer;">Ejecuci&oacute;n por cuentas de gastos horizontal</li>
          <li onClick="location.href='presu-auxiliarcuentacomprobante.php'" style="cursor:pointer;">Ejecuci&oacute;n por tipo de comprobante</li>
          <li onClick="location.href='presu-estadoregistro.php'" style="cursor:pointer;">Estado de registros</li>
          <li onClick="location.href='presu-reportesaldopresupuestal.php'" style="cursor:pointer;">Reportes saldo presupuestal</li>
        </ol>
      </td>
      </tr>
    </table>
  </form>
  </div>
  </div>
</body>
<script>
  jQuery(function($) {
    var user = "<?php echo $_SESSION['cedulausu']; ?>";
    var bloque = '';
    $.post('peticionesjquery/seleccionavigencia.php', {
      usuario: user
    }, selectresponse);


    $('#cambioVigencia').change(function(event) {
      var valor = $('#cambioVigencia').val();
      var user = "<?php echo $_SESSION['cedulausu']; ?>";
      var confirma = confirm('�Realmente desea cambiar la vigencia?');
      if (confirma) {
        var anobloqueo = bloqueo.split("-");
        var ano = anobloqueo[0];
        if (valor < ano) {
          if (confirm("Tenga en cuenta va a entrar a un periodo bloqueado. Desea continuar")) {
            $.post('peticionesjquery/cambiovigencia.php', {
              valor: valor,
              usuario: user
            }, updateresponse);
          } else {
            location.reload();
          }

        } else {
          $.post('peticionesjquery/cambiovigencia.php', {
            valor: valor,
            usuario: user
          }, updateresponse);
        }

      } else {
        location.reload();
      }

    });

    function updateresponse(data) {
      json = eval(data);
      if (json[0].respuesta == '2') {
        alert("Vigencia modificada con exito");
      } else if (json[0].respuesta == '3') {
        alert("Error al modificar la vigencia");
      }
      location.reload();
    }

    function selectresponse(data) {
      json = eval(data);
      $('#cambioVigencia').val(json[0].vigencia);
      bloqueo = json[0].bloqueo;
    }

  });
</script>

</html>