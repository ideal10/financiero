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
  <title>:: SieS - Tesoreria</title>
  <link href="css/css2.css" rel="stylesheet" type="text/css" />
  <link href="css/css3.css" rel="stylesheet" type="text/css" />
  <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
  <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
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

    function buscacta(e) {
      if (document.form2.cuenta.value != "") {
        document.form2.bc.value = '1';
        document.form2.submit();
      }
    }

    function validar() {
      document.form2.submit();
    }

    function buscater(e) {
      if (document.form2.tercero.value != "") {
        document.form2.bt.value = '1';
        document.form2.submit();
      }
    }

    function agregardetalle() {
      if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
        document.form2.agregadet.value = 1;
        //			document.form2.chacuerdo.value=2;
        document.form2.submit();
      } else {
        alert("Falta informacion para poder Agregar");
      }
    }

    function eliminar(variable) {
      if (confirm("Esta Seguro de Eliminar")) {
        document.form2.elimina.value = variable;
        //eli=document.getElementById(elimina);
        vvend = document.getElementById('elimina');
        //eli.value=elimina;
        vvend.value = variable;
        document.form2.submit();
      }
    }
    //************* genera reporte ************
    //***************************************
    function guardar() {

      if (document.form2.fecha.value != '') {
        if (confirm("Esta Seguro de Guardar")) {
          document.form2.oculto.value = 2;
          document.form2.submit();
        }
      } else {
        alert('Faltan datos para completar el registro');
        document.form2.fecha.focus();
        document.form2.fecha.select();
      }
    }

    function pdf() {
      document.form2.action = "teso-pdftraslados.php";
      document.form2.target = "_BLANK";
      document.form2.submit();
      document.form2.action = "";
      document.form2.target = "";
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
        <button type="button" onclick="location.href='teso-traslados.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
        <button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
  <form name="form2" method="post" action="teso-corrigetraslados.php">
    <table class="inicio" align="center">
      <tr>
        <td class="titulos" colspan="6">:. Buscar Traslados de Bancos </td>
        <td width="139" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
      </tr>
      <tr>
        <td width="162" class="saludo1">Numero Comprobante:</td>
        <td width="179"><input name="numero" type="text" value="" size="15">
        </td>
        <td width="131" class="saludo1">Fecha Inicial: </td>
        <td width="131"><input name="fechaini" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10">
          <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
        </td>
        <td width="147" class="saludo1">Fecha Final: </td>
        <td width="149"><input name="fechafin" type="text" id="fc_1198971546" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10">
          <a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
        </td>
        <input name="oculto" type="hidden" value="1">
      </tr>
    </table>
    <div class="subpantallap" style="height:68.5%; width:99.6%; overflow-x:hidden;">
      <?php
      $oculto = $_POST['oculto'];
      if ($_POST['oculto']) {
        $linkbd = conectar_bd();
        $crit1 = " ";
        $crit2 = " ";

        //sacar el consecutivo 
        //$sqlr="select *from pptosideforigen where".$crit1.$crit2." order by pptosideforigen.codigo";
        $sqlr = "select *from  comprobante_cab,tesotraslados_cab where comprobante_cab.numerotipo=tesotraslados_cab.id_consignacion and comprobante_cab.tipo_comp='10'" . $crit1 . $crit2 . " order by comprobante_cab.numerotipo";

        echo "<div><div>sqlr:" . $sqlr . "</div></div>";
        $resp = mysql_query($sqlr, $linkbd);
        $ntr = mysql_num_rows($resp);
        $con = 1;

        echo "<table class='inicio' align='center' ><tr><td colspan='6' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='2'>Comprobante de Consignaci�n Encontrados: $ntr</td></tr><tr><td width='150' class='titulos2'>Numero Comprobante</td><td class='titulos2'>Fecha</td><td class='titulos2'>Concepto Traslado</td><td width='15%' class='titulos2'>Estado</td><td class='titulos2' width='5%'><center>Anular</td><td class='titulos2' width='5%'><center>Editar</td></tr>";
        //echo "nr:".$nr;
        $iter = 'saludo1';
        $iter2 = 'saludo2';
        while ($row = mysql_fetch_row($resp)) {
          echo "<tr ><td class='$iter'>$row[1]</td><td class='$iter'>$row[12]</td><td class='$iter'>$row[15]</td><td class='$iter'>$row[14]</td><td class='$iter'><a href='#'><center><img src='imagenes/anular.png'></center></a></td><td class='$iter'><a href='teso-editatraslados.php?idr=$row[0]&dc=$row[1]'><center><img src='imagenes/buscarep.png'></center></a></td></tr>";
          $sqlr2 = "update tesotraslados_cab set id_comp=$row[0] where id_consignacion=$row[1]";
          mysql_query($sqlr2, $linkbd);
          echo "<br>$sqlr2";
          $con += 1;
          $aux = $iter;
          $iter = $iter2;
          $iter2 = $aux;
        }
        echo "</table>";
      }
      ?></div>
  </form>
</body>

</html>