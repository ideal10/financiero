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
  <title>:: Spid - Control de Activos</title>
  <link href="css/css2.css" rel="stylesheet" type="text/css" />
  <link href="css/css3.css" rel="stylesheet" type="text/css" />
  <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
  <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
  <script>
    function guardar() {
      var validacion01 = document.getElementById('codigo').value;
      var validacion02 = document.getElementById('nombre').value;
      if (validacion01.trim() != '' && validacion02.trim() != '' && document.form2.contdet.value != 0) {
        despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
      } else {
        despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
        document.form2.nombre.focus();
        document.form2.nombre.select();
      }
    }

    function agregardetalle() {
      validacion01 = document.getElementById('nombredet').value
      if (validacion01.trim() != '') {
        document.form2.agregadet.value = 1;
        document.form2.submit();
      } else {
        despliegamodalm('visible', '2', 'Falta informaci�n para poder Agregar Detalle de Modalidad');
      }
    }

    function eliminar(variable) {
      document.getElementById('elimina').value = variable;
      despliegamodalm('visible', '4', 'Esta Seguro de Eliminar el Detalle de Modalidad', '2');
    }

    function despliegamodalm(_valor, _tip, mensa, pregunta) {
      document.getElementById("bgventanamodalm").style.visibility = _valor;
      if (_valor == "hidden") {
        document.getElementById('ventanam').src = "";
      } else {
        switch (_tip) {
          case "1":
            document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
            break;
          case "2":
            document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
            break;
          case "3":
            document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
            break;
          case "4":
            document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
            break;
        }
      }
    }

    function funcionmensaje() {
      document.location.href = "acti-grupos.php?idproceso=" + document.getElementById('codigo').value
    }

    function respuestaconsulta(pregunta) {
      switch (pregunta) {
        case "1":
          document.form2.oculto.value = 2;
          document.form2.submit();
          break;
        case "2":
          document.form2.contdet.value = parseInt(document.form2.contdet.value) - 1;
          document.form2.submit();
          break;
      }
    }
  </script>
  <?php titlepag(); ?>
</head>

<body>

  <span id="todastablas2"></span>
  <table>
    <tr>
      <script>
        barra_imagenes("acti");
      </script><?php cuadro_titulos(); ?>
    </tr>
    <tr><?php menu_desplegable("acti"); ?></tr>
  </table>
    <div class="bg-white group-btn p-1">
        <button type="button" onclick="location.href='acti-grupos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
        <button type="button" onclick="location.href='acti-buscagrupo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Buscar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
            </svg>
        </button>
        <button type="button" onClick="mypop=window.open('acti-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
            </svg>
        </button>
    </div>
  <div id="bgventanamodalm" class="bgventanamodalm">
    <div id="ventanamodalm" class="ventanamodalm">
      <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
      </IFRAME>
    </div>
  </div>
  <form name="form2" method="post">
    <?php
    $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
    if ($_POST['oculto'] == "") {
      $_POST['contdet'] = 0;
    }
    ?>
    <table class="inicio">
      <tr>
        <td class="titulos" colspan="5">Buscar Clase</td>
        <td class="cerrar" style='width:7%'><a href="acti-principal.php">&nbsp;Cerrar</a></td>
      </tr>
      <tr>
        <td class="saludo1" style="width:8%">Codigo:</td>
        <td style="width:10%;">
          <input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo'] ?>" style="width:80%;" readonly>
        </td>
        <td class="saludo1" style="width:8%;">Nombre:</td>
        <td>
          <select name="nombre" id="nombre" onKeyUp="return tabular(event,this)" style="width:80%;">
            <option value='' selected>Seleciona una Clase...</option>
            <?php
            $sqlrClase = "SELECT * FROM acti_clase WHERE estado='S'";
            $respClase = mysql_query($sqlrClase, $linkbd);
            while ($rowClase = mysql_fetch_row($respClase)) {
              if ($_POST['nombre'] == $rowClase[0]) {
                echo "<option value='$rowClase[0]' selected>:. $rowClase[1]</option>";
              } else {
                echo "<option value='$rowClase[0]'>:. $rowClase[1]</option>";
              }
            }
            ?>
          </select>
        </td>
      </tr>
    </table>
    <table class="inicio">
      <tr>
        <td class="titulos" colspan="4">Agregar Grupos</td>
      </tr>
      <tr>
        <td class="saludo1" style="width:8%">Nombre:</td>
        <td>
          <input type="text" name="nombredet" id="nombredet" value="<?php echo $_POST['nombredet']; ?>" style="width:54.5%;">
          <input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()">
        </td>
      </tr>
    </table>
    <input type="hidden" name="oculto" value="1" />
    <input type="hidden" value="0" name="agregadet">
    <input type="hidden" name="contdet" id="contdet" value="<?php echo $_POST['contdet']; ?>">
    <input type='hidden' name='elimina' id='elimina' value="<?php echo $_POST['elimina']; ?>">
    <div class="subpantalla" style="height:56%; width:99.6%; overflow-x:hidden;">
      <table class="inicio">
        <tr>
          <td class="titulos" colspan="4">Grupos</td>
        </tr>
        <tr>
          <td class="titulos2">No</td>
          <td class="titulos2">Nombre Variable</td>
          <td class="titulos2"><img src="imagenes/del.png"></td>
        </tr>
        <?php
        if ($_POST['elimina'] != '') {
          $posi = $_POST['elimina'];
          unset($_POST['dids'][$posi]);
          unset($_POST['dnvars'][$posi]);
          unset($_POST['dadjs'][$posi]);
          $_POST['dids'] = array_values($_POST['dids']);
          $_POST['dnvars'] = array_values($_POST['dnvars']);
          $_POST['dadjs'] = array_values($_POST['dadjs']);
          echo "<script>document.form2.elimina.value='';</script>";
        }
        if ($_POST['agregadet'] == '1') {
          if (true) {
            $_POST['dids'][] = $_POST['iddet'];
            $_POST['dnvars'][] = $_POST['nombredet'];
            $_POST['dadjs'][] = $_POST['adjuntodet'];
            $_POST['agregadet'] = 0;
            echo "
                            <script>
                              document.form2.nombredet.value=''; 
                              document.form2.contdet.value=parseInt(document.form2.contdet.value)+1;
                            </script>";
          }
        }
        $iter = 'saludo1';
        $iter2 = 'saludo2';
        for ($x = 0; $x < count($_POST['dnvars']); $x++) {
          $sqlr = "SELECT MAX(id) FROM acti_grupo WHERE id_clase='$_POST[codigo]'";
          $resp = mysql_query($sqlr, $linkbd);
          $row = mysql_fetch_row($resp);
          $id = $row[0] + $x + 1;
          $placa = '';
          if ($id < 10) {
            $placa = '00' . $id;
          } else if ($id < 100) {
            $placa = '0' . $id;
          }
          echo "
                            <tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
                                <td>
                                    <input class='inpnovisibles' name='dids[]' value='" . ($placa) . "' type='text' size='5' readonly>
                                </td>
                                <td>
                                    <input class='inpnovisibles' name='dnvars[]' value='" . $_POST['dnvars'][$x] . "' type='text' size='80' readonly>
                                </td>
                                <td><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td>
                            </tr>";
          $aux = $iter;
          $iter = $iter2;
          $iter2 = $aux;
        }
        ?>
      </table>
    </div>
    <?php
    //********guardar
    if ($_POST['oculto'] == "2") {
      //echo "Guarda";
      for ($x = 0; $x < count($_POST['dnvars']); $x++) {
        $sqlr = "SELECT MAX(id) FROM acti_grupo WHERE id_clase='$_POST[codigo]'";
        $resp = mysql_query($sqlr, $linkbd);
        $row = mysql_fetch_row($resp);
        $id = $row[0] + 1;
        if ($id < 10) {
          $sqlr = "INSERT into acti_grupo (id,id_clase,nombre,placa) values ('$id','$_POST[codigo]','" . $_POST['dnvars'][$x] . "','00$id')";
        } else if ($id < 100) {
          $sqlr = "INSERT into acti_grupo (id,id_clase,nombre,placa) values ('$id','$_POST[codigo]','" . $_POST['dnvars'][$x] . "','0$id')";
        }
        mysql_query($sqlr, $linkbd);
      }
      echo "<script>despliegamodalm('visible','1','Se ha almacenado el Grupo con Exito');</script>";
    }
    ?>
  </form>
  <script type="text/javascript">
    $("#nombre").change(function() {
      $("#codigo").val(this.value);
    });
  </script>
</body>

</html>