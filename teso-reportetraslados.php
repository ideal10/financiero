<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html" />
  <meta http-equiv="X-UA-Compatible" content="IE=9" />
  <title>:: Spid - Tesoreria</title>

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
  <script>
    function buscacta(e) {
      if (document.form2.cuenta.value != "") {
        document.form2.bc.value = '1';
        document.form2.submit();
      }
    }
  </script>
  <script language="JavaScript1.2">
    function validar() {
      document.form2.submit();
    }
  </script>
  <script>
    function buscater(e) {
      if (document.form2.tercero.value != "") {
        document.form2.bt.value = '1';
        document.form2.submit();
      }
    }
  </script>
  <script>
    function agregardetalle() {
      if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
        document.form2.agregadet.value = 1;
        //			document.form2.chacuerdo.value=2;
        document.form2.submit();
      } else {
        alert("Falta informacion para poder Agregar");
      }
    }
  </script>
  <script>
    //************* genera reporte ************
    //***************************************
    function eliminar(idr) {
      if (confirm("Esta Seguro de Eliminar el Traslado " + idr)) {
        document.form2.oculto.value = 2;
        document.form2.var1.value = idr;
        document.form2.submit();
      }
    }
  </script>

  <script>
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
  </script>
  <script>
    function pdf() {
      document.form2.action = "teso-pdftraslados.php";
      document.form2.target = "_BLANK";
      document.form2.submit();
      document.form2.action = "";
      document.form2.target = "";
    }
  </script>
  <script src="css/programas.js"></script>
  <script src="css/calendario.js"></script>
  <link href="css/css2.css" rel="stylesheet" type="text/css" />
  <link href="css/css3.css" rel="stylesheet" type="text/css" />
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
        <button type="button" onclick="location.href='teso-reportetraslados.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
        <button type="button" onclick="window.open('<?php echo "archivos/" . $_SESSION['usuario'] . "-reportetraslados.csv"; ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
            <span>Exportar CSV</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
            </svg>
        </button>
        <button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
            </svg>
        </button>
    </div>
  <tr>
    <td colspan="3" class="tablaprin">
      <form name="form2" method="post" action="teso-reportetraslados.php">
        <table class="inicio" align="center">
          <tr>
            <td class="titulos" colspan="6">:. Reporte Traslados de Bancos </td>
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
            <input name="oculto" type="hidden" value="1"><input name="var1" type="hidden" value=<?php echo $_POST['var1']; ?>>
          </tr>
        </table>
        <?php

        ?>
      </form>
      <div class="subpantallap">
        <?php
        $oculto = $_POST['oculto'];
        if ($_POST['oculto']) {
          $linkbd = conectar_bd();
          $crit1 = " ";
          $crit2 = " ";
          if ($_POST['numero'] != "")
            $crit1 = " and tesotraslados_cab.id_consignacion like '%" . $_POST['numero'] . "%' ";
          if ($_POST['fechaini'] != "" and $_POST['fechafin'] != "") {
            preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fechaini'], $fecha);
            $fechai = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
            preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fechafin'], $fecha);
            $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
            $crit2 = " and tesotraslados_cab.fecha between '$fechai' and '$fechaf'  ";
          }
          //sacar el consecutivo 
          //$sqlr="select *from pptosideforigen where".$crit1.$crit2." order by pptosideforigen.codigo";
          $sqlr = "select * from  tesotraslados_cab left join tesotraslados on tesotraslados_cab.id_consignacion=tesotraslados.id_trasladocab where tesotraslados_cab.estado='S' " . $crit1 . $crit2 . " order by tesotraslados_cab.id_consignacion DESC";
          //echo "<div><div>sqlr:".$sqlr."</div></div>";
          $resp = mysql_query($sqlr, $linkbd);
          $ntr = mysql_num_rows($resp);
          $con = 1;
          $namearch = "archivos/" . $_SESSION['usuario'] . "-reportetraslados.csv";
          $Descriptor1 = fopen($namearch, "w+");
          fputs($Descriptor1, "TRASLADO;FECHA;CONCEPTO TRASLADO;BANCO ORIGEN;CUENTA ORIGEN;BANCO DESTINO;CUENTA DESTINO;VALOR;ESTADO\r\n");
          echo "<table class='inicio' align='center' ><tr><td colspan='9' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='9'>Traslados Encontrados: $ntr</td></tr><tr><td width='3%' class='titulos2'>No Traslado</td><td class='titulos2' width='8%'>Fecha</td><td class='titulos2'>Concepto Traslado</td><td class='titulos2'>Banco Origen</td><td class='titulos2'>Cuenta Origen</td><td class='titulos2'>Banco Destino</td><td class='titulos2'>Cuenta Destino</td><td class='titulos2'>Valor</td><td width='5%' class='titulos2'>Estado</td></tr>";
          //echo "nr:".$nr;
          $iter = 'zebra1';
          $iter2 = 'zebra2';
          while ($row = mysql_fetch_row($resp)) {
            echo "<tr class='$iter'><td >$row[0]</td><td >$row[2]</td><td >$row[5]</td><td >" . buscatercero($row[12]) . "</td><td >$row[11]</td><td >" . buscatercero($row[15]) . "</td><td >$row[14]</td><td >" . number_format($row[16], 2) . "</td><td ><img src='imagenes\confirm.png'></td></tr>";
            fputs($Descriptor1, $row[0] . ";" . $row[2] . ";" . $row[5] . ";" . strtoupper(buscatercero($row[12])) . ";" . $row[11] . ";" . strtoupper(buscatercero($row[15])) . ";" . $row[14] . ";" . $row[16] . ";" . $row[4] . "\r\n");

            $con += 1;
            $aux = $iter;
            $iter = $iter2;
            $iter2 = $aux;
          }
          echo "</table>";
        }
        fclose($descriptor);
        ?></div>
    </td>
  </tr>
  </table>
</body>

</html>