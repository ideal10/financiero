<?php
/**
 * RETIRED - predial retirement (gen-1 -> AMS). Dead code, kept for reference only.
 * Reason: old copy of teso-importapredial.php, not linked.
 * Superseded by AMS Predial > Actualizacion IGAC (teso-ams-updateigac.php).
 * Do not extend, reuse or link to this file.
 */
//V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require('php-excel-reader/excel_reader2.php');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html" />
  <meta http-equiv="X-UA-Compatible" content="IE=9" />
  <title>:: SPID - Tesoreria</title>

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
    function pdf() {
      document.form2.action = "pdfbalance.php";
      document.form2.target = "_BLANK";
      document.form2.submit();
      document.form2.action = "";
      document.form2.target = "";
    }
  </script>
  <script>
    //************* genera reporte ************
    //***************************************
    function guardar() {

      if (confirm("Esta Seguro de Guardar")) {
        document.form2.oculto.value = 2;
        document.form2.submit();
      }
    }
  </script>

  <script src="css/calendario.js"></script>
  <script src="css/programas.js"></script>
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
        <button type="button" onclick="location.href='teso-importapredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
        <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
        <button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
            </svg>
        </button>
        <button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
            <span>Exportar PDF</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
            </svg>
        </button>
        <button type="button" onclick="location.href='teso-gestionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
            <span>Atrás</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
            </svg>
        </button>
    </div>
  <script type="text/javascript">
    var documentoCargado = false;

    function cargarDocumento() {
      document.form2.submit();
      documentoCargado = true;
    }
    var guardarCambios = false;

    function guardarCambios() {
      if (confirm("¿Esta seguro de guardar?")) {
        // document.form2.oculto.value=2;
        document.form2.submit();
      }
      guardarCambios = true;
    }
  </script>

  <tr>
    <td colspan="3" class="tablaprin">
      <form action="teso-importapredial.php" method="post" enctype="multipart/form-data" name="form2">
        <?php
        $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
        ?>
        <table align="center" class="inicio">
          <tr>
            <td class="titulos" colspan="5">.: Importar Predial</td>
            <td width="72" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
          </tr>
          <tr>
            <td width="142" class="saludo1">Seleccione Archivo: </td>
            <td width="273">
              <input type="file" name="archivotexto" id="archivotexto">
            </td>
            <td width="555">
              <input type="button" name="generar" value="Cargar" onClick="cargarDocumento()">
              <input type="button" name="guardar" value="Guardar" onClick="guardarCambios()">
              <input name="oculto" type="hidden" value="1">
            </td>
          </tr>
        </table>
        <script type="text/javascript">
          var vigusu = "<?php echo $vigusu; ?>";
        </script>
        <script>
          console.log('PHP: ', vigusu);
        </script>

        <div class="subpantalla" id="subpantallaPredial">
          <?php
          $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
          //**** para sacar la consulta del balance se necesitan estos datos ********
          //**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final
          if (documentoCargado) {
            $oculto = $_POST['oculto'];
            if (is_uploaded_file($_FILES['archivotexto']['tmp_name'])) {
              $archivo = $_FILES['archivotexto']['name'];
              $archivoF = "./archivos/$archivo";
              $archivoSubido = move_uploaded_file($_FILES['archivotexto']['tmp_name'], $archivoF);
              $contenidos = fopen($archivoF, "r+") or die("No fue posible abrir el archivo...");
              //La extensión del archivo determina su método de lectura.
              $ext = pathinfo($archivo, PATHINFO_EXTENSION);

              if ($ext == "xls") {  //Si el archivo es .xls (Excel 97-2003)
                $data = new Spreadsheet_Excel_Reader("$archivoF", false);

                // Imprime la tabla con el contenido del archivo de Excel
                echo $data->dump($row_numbers = false, $col_letters = false, $sheet = 0, $table_class = 'excel predial inicio');

                $dataRows = $data->rowcount();
                $linkbd = conectar_bd();

                for ($i = 2; $i <= $dataRows; $i++) {
                  $ord = $data->val($i, 'E');
                  //Proceso de llenado tabla tesoprediosavaluos
                  if ($ord == 1) { //Se realiza un solo registro por cedula catastral
                    $vigencia = $data->val($i, 'R');
                    $vigencia = substr($vigencia, -4);
                    $codigocatastral = $data->val($i, 'C');
                    $avaluo = $data->val($i, 'P');
                    $tot = $data->val($i, 'F');
                    //Damos formato a tot de un string de tres caracteres "001"
                    switch (strlen($tot)) {
                      case 0:
                        $tot = '000';
                        break;
                      case 1:
                        $tot = '00' . $tot;
                        break;
                      case 2:
                        $tot = '0' . $tot;
                        break;
                      case 3:
                        $tot = '' . $tot;
                        break;
                    }
                    $met2 = $data->val($i, 'N');
                    $areacon = $data->val($i, 'O');
                    $consulta = sprintf(
                      "INSERT INTO tesoprediosavaluos (vigencia, codigocatastral, avaluo, pago, estado, tot, ord, met2, areacon)
          VALUES (%s, '%s', %F, 'N', 'S', '%s', '001', %u, %u)",
                      mysql_real_escape_string($vigencia),
                      mysql_real_escape_string($codigocatastral),
                      mysql_real_escape_string($avaluo),
                      mysql_real_escape_string($tot),
                      mysql_real_escape_string($met2),
                      mysql_real_escape_string($areacon)
                    );

                    if (guardarCambios) {
                      $resultado = mysql_query($consulta);
                      confirm("Aja");
                    }

                    //LA IINSERCION AUN NO FUNCIONA. FALTA REVISAR EL CAMPO AVALUO PUES ESTA TRAYENDO EL SIGNO $ A UN CAMPO NUMERICO
                    //   if (!$resultado) {
                    //     $mensaje  = 'Consulta no válida: ' . mysql_error() . "\n";
                    //     $mensaje .= 'Consulta completa: ' . $consulta;
                    //     die($mensaje);
                    // }


                  }
                }
              } else {
                echo "El archivo debe tener extension .xls (Excel 97-2003)";
              }
              fclose($contenidos);
            }
          }
          // if($_POST[oculto])
          // {
          //
          //   $linkbd=conectar_bd();
          //   //Borrar el balance de prueba anterior
          //   //$sqlr="Delete from cuentas";
          //   //mysql_query($sqlr,$linkbd);
          //   $fich=$archivoF;
          //   //echo "Archivo: $fich <br>";
          //   $contenido = fopen($fich,"r+") or die("Unable to open file!");
          //   $exito=0;
          //   $errores=0;
          //   echo "<table class='inicio'>";
          //   $i=0;
          //   $enc=0;
          //   $predial[]=array();
          //    while(!feof($contenido))
          //    {
          //      $buffer = fgets($contenido,4096);
          //      $buffer=ereg_replace("[/*]", "", $buffer);
          //      $datos =  split("[\t\n\r;,'$'  ]+",$buffer);
          //     //echo "<br>Linea ".trim($datos[0])." ".trim($datos[1])." ".trim($datos[2])." ".trim($datos[3])." " ;
          //     //$arrayDatos = explode(",", $linea);
          //     //echo "<br>Linea ".implode(',', trim($datos)) ;
          //     $tama=count(is_array($datos ?? null) ? $datos : []);
          //     $pl=strlen($datos[1]);
          //     //strpos($datos,"[' C ']",
          //     //echo "c:".$tama;
          //
          //     if(substr($datos[1],0,2)=='TA' && $enc==0)
          //     {
          //     	echo "<tr><td class='saludo1'>0</td>";
          //     	$predial[0][0]=0;
          //         echo "<td class='saludo1'>$datos[1]</td>";
          //     	$predial[0][1]=$datos[1];
          //         echo "<td class='saludo1'>$datos[2]</td>";
          //     	$predial[0][2]=$datos[2];
          //         echo "<td class='saludo1'>$datos[3]</td>";
          //     	$predial[0][3]=$datos[3];
          //         echo "<td class='saludo1'>$datos[4] $datos[5] $datos[6]</td>";
          //     	$predial[0][4]=$datos[4]." ".$datos[5]." ".$datos[6];
          //         echo "<td class='saludo1'>$datos[7]</td>";
          //     	$predial[0][5]=$datos[7];
          //         echo "<td class='saludo1'>$datos[8]</td>";
          //     	$predial[0][6]=$datos[8];
          //         echo "<td class='saludo1'>$datos[9]</td>";
          //     	$predial[0][7]=$datos[9];
          //         echo "<td class='saludo1'>$datos[10]</td>";
          //     	$predial[0][8]=$datos[10];
          //     	echo "<td class='saludo1'>$datos[11]</td>";
          //     	$predial[0][9]=$datos[11];
          //         echo "<td class='saludo1'>$datos[12]</td>";
          //     	$predial[0][10]=$datos[12];
          //     	echo "<td class='saludo1'>$datos[13]</td>";
          //     	$predial[0][11]=$datos[13];
          //         echo "<td class='saludo1'>$datos[14]$datos[15]$datos[16]$datos[17]$datos[18]$datos[19]$datos[20]$datos[21]</td>";
          //     	$predial[0][12]="$datos[14]$datos[15]$datos[16]$datos[17]$datos[18]$datos[19]$datos[20]$datos[21]";
          //         echo "</tr>";
          //       $enc=1;
          //     }
          //
          //     if(($pl==15 && substr($datos[1],0,2)=='00' || substr($datos[1],0,2)=='01') && $tama>7)
          //      {
          //
          //       echo "<tr><td class='saludo1'>$i</td>";
          //       $i+=1;
          //       	$predial[$i][0]=$i;
          //       $posicion=0;
          //        $nombre="";
          //       	 $nombres="";
          //       	 $cuenta=0;
          //       $direcciones="";
          //       $conc=1;
          //       for($x=1;$x<$tama-1;$x++)
          //         {
          //         //echo "<td>$x $nombres</td>";
          //
          //           if($x>3 && ($datos[$x]!='C' && $datos[$x]!='N' && $datos[$x]!='X' ) && $nombre!='1')
          //       	  {
          //       		  $nombres=$nombres." ".$datos[$x];
          //       		  $cuenta+=1;
          //       		  //$nombre='1';
          //       		 //echo "<td class='saludo1'>$nombres-----</td>";
          //       	   }
          //       	  else
          //       	  {
          //       		  if(($datos[$x]=='C' || $datos[$x]=='N' || $datos[$x]=='X' ) &&  $posicion<($x) &&  $nombre!='1')
          //       		   {
          //       			echo "<td class='saludo1'>$nombres</td>";
          //       				$predial[$i][$conc]=$nombres;
          //       				$conc+=1;
          //       			if(strlen($datos[$x-1])==1 || strlen($datos[$x-1])==0)
          //       			 {
          //       			echo "<td class='saludo1'>".$datos[$x-1]."</td>";
          //       				$predial[$i][$conc]=$datos[$x-1];
          //       				$conc+=1;
          //       			 }
          //       			 else
          //       			 {
          //       			 echo "<td class='saludo1'></td>";
          //       			 $predial[$i][$conc]="";
          //       				$conc+=1;
          //       			 }
          //       		    echo "<td class='saludo1'>$datos[$x] </td>";
          //       			$predial[$i][$conc]=$datos[$x];
          //       				$conc+=1;
          //       		    $posicion=$x;
          //       		    $nombre="1";
          //       		 	$nombres="";
          //          			}
          //       	   else{
          //       		     if(($tama-5)==$x ||($tama-4)==$x || ($tama-2)==$x || ($tama-3)==$x )
          //       		     {
          //       			  if($x==($tama-5))
          //       			   {echo "<td class='saludo1'>$direcciones</td>";
          //       			   $predial[$i][$conc]=$direcciones;
          //       				$conc+=1;}
          //       				 echo "<td class='saludo1'>$datos[$x]</td>";
          //       				 $predial[$i][$conc]=$datos[$x];
          //       				$conc+=1;
          //       			 }
          //       			else
          //       			 {
          //        				 if($x<4)
          //       				   {
          //       					   echo "<td class='saludo1'>$datos[$x]</td>";
          //       					   $predial[$i][$conc]=$datos[$x];
          //       				$conc+=1;
          //       				   }
          //       				   else
          //       				   {
          //       				 if($x>=($posicion+2) && $x<($tama-3))
          //       				 {
          //       				 $direcciones=$direcciones." ".$datos[$x];
          //       //				 echo "<td class='saludo1'>$datos[$x]</td>";
          //       				 }
          //       			     else
          //       				 {
          //       				 if($x==($tama-5))
          //       				   {echo "<td class='saludo1'>$direcciones </td>";
          //       				   $predial[$i][$conc]=$direcciones;
          //       				$conc+=1;}
          //       				   else
          //       				   {
          //       				 echo "<td class='saludo1'>$datos[$x]</td>";
          //       				 $predial[$i][$conc]=$datos[$x];
          //       				$conc+=1;
          //       				   }
          //       				 }
          //       				}
          //       			  }
          //       	   		 //	$nombres="";
          //       		 	 //$nombre="";
          //       			}
          //            	}
          //         }
          //         echo "</tr>";
          //       }
          //    //echo "<tr><td class='saludo1'><center>Se han Insertado con Exito: $exito <img src='imagenes/confirm.png' ></center></td></tr>";
          //    //echo "<tr><td class='saludo1'><center>Errores: $errores <img src='imagenes/alert.png' ></center></td></tr>";
          //   }
          //  echo "</table>";
          // }
          // 
          ?>
          <!-- // </div></form></td></tr>
  // <tr><td>
  // <table class="inicio"> -->
          <?php
          // if($_POST[oculto]==2)
          // {
          //     $nt=count(is_array($predial[0] ?? null) ? $predial[0] : []);
          //     $nf=count(is_array($predial ?? null) ? $predial : []);
          //     //echo "f:$nt C:$nf";
          //     $ai=0;
          //     $na=0;
          //     $err=0;
          //     for($nx=1;$nx<$nf;$nx++)
          //      {
          //
          //
          //     	$sqlr="select count(*) from tesopredios where cedulacatastral='".$predial[$nx][1]."' and estado ='S'";
          //     	$resp = mysql_query($sqlr,$linkbd);
          //     	$ntr = mysql_fetch_row($resp);
          //     	if($ntr[0]==0)
          //     	 {
          //     		 $naval=ereg_replace("[.]","",$predial[$nx][12]);
          //     	$sqlr2="insert into tesopredios (cedulacatastral,ord,tot,e,d,documento,nombrepropietario,direccion,ha,met2,areacon,avaluo,vigencia,estado,tipopredio,clasifica,estratos) values ('".$predial[$nx][1]."','".$predial[$nx][2]."','".$predial[$nx][3]."','".$predial[$nx][5]."','".$predial[$nx][6]."','".$predial[$nx][7]."','".$predial[$nx][4]."','".$predial[$nx][8]."','".$predial[$nx][9]."','".$predial[$nx][10]."','".$predial[$nx][11]."','".$naval."','".$vigusu."','S','','','')";
          //     	$na+=1;
          //     	 //echo "<br><div class='saludo1'>$sqlr2</div>";
          //     	//echo "$sqlr2";
          //     		if(!mysql_query($sqlr2,$linkbd))
          //     		 {
          //     			$err+=1;
          //     		 }
          //     		 else
          //     		 {
          //     	$sqlr="insert into tesoprediosavaluos (vigencia,codigocatastral,avaluo,pago,estado,ord,tot) values('".$vigusu."','".$predial[$nx][1]."','".$naval."','N','S','".$predial[$nx][2]."','".$predial[$nx][3]."') ";
          //     		mysql_query($sqlr,$linkbd);
          //     			$ai+=1;
          //     			//echo "<br>$ntr $sqlr";
          //     		 }
          //     	//
          //     	 }
          //     	 else
          //     	  {
          //     	  $naval=ereg_replace("[.]","",$predial[$nx][12]);
          //     	  $sqlr="update tesopredios set vigencia='".$vigusu."', documento='".$predial[$nx][7]."', nombrepropietario='".$predial[$nx][4]."', ha='".$predial[$nx][9]."', met2='".$predial[$nx][10]."', direccion='".$predial[$nx][8]."', areacon='".$predial[$nx][10]."', avaluo='".$naval."'  where cedulacatastral='".$predial[$nx][1]."' ";
          //     	//  echo "$sqlr --- ";
          //     	  mysql_query($sqlr,$linkbd);
          //     	  $sqlr="insert into tesoprediosavaluos (vigencia,codigocatastral,avaluo,pago,estado,ord,tot) values('".$vigusu."','".$predial[$nx][1]."','".$naval."','N','S','".$predial[$nx][2]."','".$predial[$nx][3]."') ";
          //     	  // echo "<br>$sqlr";
          //     	  mysql_query($sqlr,$linkbd);
          //     	  $ai+=1;
          //     		//echo "<br>$ntr $sqlr";
          //     	  }
          //
          //     	//echo "<tr> ";
          //     //for ($x=0;$x<$nt;$x++)
          //       //{
          //      	//echo "<td class='saludo1'>".$predial[$nx][$x]."</td>";
          //        //}
          //        //echo"</tr>";
          //
          //      }
          //       echo "<tr><td class='saludo1'>Avaluos Actualizados: $ai <img src='imagenes\confirm.png'></td></tr>";
          //       echo "<tr><td class='saludo1'>Nuevos Predios: $na <img src='imagenes\confirm.png'></td></tr>";
          //   }
          // 
          ?>

          <!-- // </table>
// </td></tr> -->
          </table>
</body>

</html>