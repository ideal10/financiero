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
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
  <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
  <meta http-equiv="X-UA-Compatible" content="IE=9" />
  <title>IDEAL 10 SAS - Presupuesto</title>
  <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
  <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
  <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
  <script src="css/calendario.js"></script>
  <script src="css/programas.js"></script>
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

    function pdf() {
      document.form2.action = "pdfbalance.php";
      document.form2.target = "_BLANK";
      document.form2.submit();
      document.form2.action = "";
      document.form2.target = "";
    }
  </script>
  <?php titlepag(); ?>
</head>

<body>
  <div class="d-flex" style="height:100vh">
  <?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
  <div class="w-100 content-display">
  <?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

  <span id="todastablas2"></span>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex">
        <button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
        <button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
            <span>Exportar PDF</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
            </svg>
        </button>
        <button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
            </svg>
        </button>
    </div>
    	<?php getTemplateLegacy('legacyMenuSearch'); ?>
    </div>
  <form name="form2" method="post" action="presu-auxiliarcuenta.php">
    <table align="center" class="inicio">
      <tr>
        <td class="titulos" colspan="11">.: Auxilar por Cuenta</td>
        <td width="8%" class="cerrar"><a href="cont-principal.php"> Cerrar</a></td>
      </tr>
      <tr>
        <td class="saludo1">Cuenta: </td>
        <td width="110" valign="middle"><input type="text" id="cuenta" name="cuenta" size="8" onKeyPress="javascript:return solonumeros(event)"
            onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();"><input type="hidden" value="0" name="bc"><a href="#" onClick="mypop=window.open('cuentas-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
        <td width="486"><input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" size="70" readonly> <input name="oculto" type="hidden" value="1"> </td>
        <td width="10%" class="saludo1">Fecha Inicial:</td>
        <td width="13%"><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
        <td width="9%" class="saludo1">Fecha Final: </td>
        <td width="13%"><input name="fecha2" type="text" id="fc_1198971546" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
      </tr>
      <tr>
        <td class="saludo1">Cuenta Inicial: </td>
        <td></td>
        <td class="saludo1">Cuenta Final: </td>
        <td></td>
        <td><input type="button" name="generar" value="Generar" onClick="document.form2.submit()"></td>
      </tr>
      <tr>
        <td></td>
      </tr>
    </table>

    <div class="subpantallac5" style="height:61.4%; width:99.6%; overflow-x:hidden;">
      <?php
      //**** para sacar la consulta del balance se necesitan estos datos ********
      //**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
      $oculto = $_POST['oculto'];
      if ($_POST['oculto']) {
        $sumad = 0;
        $sumac = 0;
        preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
        $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
        preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha2'], $fecha);
        $fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
        echo "<table class='inicio' ><tr><td colspan='8' class='titulos'>Auxiliar por Cuenta</td></tr>";
        $nc = buscacuenta($_POST['cuenta']);
        echo "<tr><td class='saludo3'>Cuenta:</td><td class='saludo3'>$_POST[cuenta]</td><td class='saludo3' colspan='4'>$nc</td></tr>";
        echo "<tr><td class='titulos2'>CUENTA</td><td class='titulos2'>PRESUPUESTO INICIAL</td><td class='titulos2'>PRESUPUESTO DEFINITIVO</td><td class='titulos2'>SALDO CDP</td><td class='titulos2'>SALDO RP</td><td class='titulos2'>CXP</td><td class='titulos2'>INGRESOS</td><td class='titulos2'>PAGOS</td></tr>";
        $linkbd = conectar_bd();
        $sqlr = "select * from pptocuentaspptoinicial where vigencia='" . $_SESSION['vigencia'] . "' and estado='S' order by CUENTA";
        //echo $sqlr;
        $res = mysql_query($sqlr, $linkbd);
        while ($row = mysql_fetch_row($res)) {
          $sqlr = "select *from tipo_comprobante where codigo=$row[2]";
          //echo $sqlr;
          $res2 = mysql_query($sqlr);
          $row2 = mysql_fetch_row($res2);
          $nt = buscatercero($row[13]);
          echo "<tr><td class='saludo3'>$row[0]</td><td class='saludo3'>$row[3]</td><td class='saludo3'>$row[5]</td><td class='saludo3'>$row[6]</td><td class='saludo3'>$row[7]</td><td class='saludo3'>" . number_format((float) ($row[9] ?? 0), 2) . "</td><td class='saludo3'>" . number_format((float) ($row[10] ?? 0), 2) . "</td><td class='saludo3'>" . number_format((float) ($row[11] ?? 0), 2) . "</td></tr>";
          $sumad += $row[17];
          $sumac += $row[18];
        }
        echo "<tr><td colspan='5'></td><td>Totales:</td><td class='saludo1'>$" . number_format((float) ($sumad ?? 0), 2) . "</td><td class='saludo1'>$" . number_format((float) ($sumac ?? 0), 2) . "</td></tr>";
      }
      ?>
    </div>
  </form>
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