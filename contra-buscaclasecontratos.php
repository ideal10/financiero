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
  <title>IDEAL 10 SAS - Contratación</title>
  <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
  <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
  <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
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
    //************* genera reporte ************
    //***************************************
    function guardar() {
      if (document.form2.documento.value != '') {
        if (confirm("Esta Seguro de Guardar")) {
          document.form2.oculto.value = 2;
          document.form2.submit();
        }
      } else {
        alert('Faltan datos para completar el registro');
      }
    }

    function validar(formulario) {
      document.form2.action = "cont-terceros.php";
      document.form2.submit();
    }

    function cleanForm() {
      document.form2.nombre1.value = "";
      document.form2.nombre2.value = "";
      document.form2.apellido1.value = "";
      document.form2.apellido2.value = "";
      document.form2.documento.value = "";
      document.form2.codver.value = "";
      document.form2.telefono.value = "";
      document.form2.direccion.value = "";
      document.form2.email.value = "";
      document.form2.web.value = "";
      document.form2.celular.value = "";
      document.form2.razonsocial.value = "";
    }
  </script>

  <?php titlepag(); ?>
</head>

<body>
  <div class="d-flex" style="height:100vh">
  <?php getTemplateLegacy('legacySidebar', ['modulo' => 'contra']); ?>
  <div class="w-100 content-display">
  <?php getTemplateLegacy('legacyHeader', ['modulo' => 'contra']); ?>

  <span id="todastablas2"></span>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex">
        <button type="button" onclick="location.href='contra-anexos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nuevo</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
            </svg>
        </button>
        <button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Guardar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
            </svg>
        </button>
        <button type="button" onClick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Buscar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
            </svg>
        </button>
        <button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Agenda</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
            </svg>
        </button>
        <button type="button" onClick="mypop=window.open('contra-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
            </svg>
        </button>
    </div>
    	<?php getTemplateLegacy('legacyMenuSearch'); ?>
    </div>
  <form name="form2" method="post" action="contra-buscaanexos.php">
    <table class="inicio" align="center">
      <tr>
        <td class="titulos" colspan="4">:: Buscar Anexos </td>
        <td width="11%" class="cerrar"><a href="meci-principal.php">Cerrar</a></td>
      </tr>
      <tr>
        <td width="6%" class="saludo1">Nombre:</td>
        <td width="49%"><input name="nombre" type="text" value="" size="40"></td>
        <td width="13%" class="saludo1">Codigo: </td>
        <td width="21%"><input name="documento" type="text" id="documento" value="" size="2" maxlength="2">
          <input name="oculto" type="hidden" value="1">
        </td>
      </tr>
    </table>
    <div class="subpantallac5">
      <?php
      $oculto = $_POST['oculto'];
      if ($_POST['oculto']) {
        $linkbd = conectar_bd();
        $crit1 = " ";
        $crit2 = " ";
        if ($_POST['nombre'] != "")
          $crit1 = " and (contraanexos.nombre like '%" . $_POST['nombre'] . "%') ";
        if ($_POST['documento'] != "")
          $crit2 = " and contraanexos.id like '%$_POST[documento]%' ";
        //sacar el consecutivo 
        $sqlr = "select *from contraanexos where contraanexos.estado<>'' " . $crit1 . $crit2 . " order by contraanexos.id";
        // echo "<div><div>sqlr:".$sqlr."</div></div>";
        $resp = mysql_query($sqlr, $linkbd);
        $ntr = mysql_num_rows($resp);
        $con = 1;
        echo "<table class='inicio' align='center' width='80%'><tr><td colspan='7' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='7'>Encontrados: $ntr</td></tr><tr><td width='5%' class='titulos2'>Codigo</td><td class='titulos2'>Nombre</td><td class='titulos2'>Tipo</td><td class='titulos2' width='5%'>ESTADO</td><td class='titulos2' width='5%'>EDITAR</td></tr>";
        //echo "nr:".$nr;
        $iter = 'saludo1';
        $iter2 = 'saludo2';
        while ($row = mysql_fetch_row($resp)) {
          $sqlr = "SELECT * FROM dominios where nombre_dominio='CONTRATACION_ANEXOS' and valor_inicial='$row[4]'";
          $res = mysql_query($sqlr, $linkbd);
          $rowEmp = mysql_fetch_row($res);
          $tipo = $rowEmp[1];
          echo "<tr ><td class='$iter'>" . strtoupper($row[0]) . "</td><td class='$iter'>" . mb_convert_encoding(strtoupper($row[1]), 'ISO-8859-1') . "</td><td class='$iter'>$tipo </td><td class='$iter'>$row[2] </td><td class='$iter'><a href='contra-editaanexos.php?idproceso=$row[0]'><center><img src='imagenes/buscarep.png'></center></a></td></tr>";
          $con += 1;
          $aux = $iter;
          $iter = $iter2;
          $iter2 = $aux;
        }
        echo "</table>";
      }
      ?>
    </div>
  </form>
  </td>
  </tr>
  </table>
  </div>
  </div>
</body>

</html>