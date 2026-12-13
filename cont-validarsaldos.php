<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "validaciones.inc";

session_start();
$linkbd_v7 = conectar_v7();
$linkbd_v7->set_charset("utf8");

date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 SAS - Informes</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="jquery-1.11.0.min.js"></script>
    <?php titlepag(); ?>
    <script>
        $(window).load(function() {
            $('#cargando').hide();
        });

        function pdf() {
            document.form2.action = "pdfvalidarchip.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function excel() {
            document.form2.action = "xlsvalidarchip.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
        }

        function validar() {
            document.form2.submit();
        }

        function validarchip() {
            document.form2.vchip.value = 1;
            document.form2.submit();
        }

        function next() {
            document.form2.pasos.value = parseFloat(document.form2.pasos.value) + 1;
            document.form2.submit();
        }

        function generar() {
            document.form2.oculto.value = 2;
            document.form2.genbal.value = 1;
            document.form2.submit();
        }

        function guardarbalance() {
            document.form2.gbalance.value = 1;
            document.form2.submit();
        }

        function guardarchip() {
            document.form2.gchip.value = 1;
            document.form2.submit();
        }

        function cargarotro() {
            document.form2.cargabal.value = 1;
            document.form2.submit();
        }

        function checktodos() {
            cali = document.getElementsByName('ctes[]');
            for (var i = 0; i < cali.length; i++) {
                if (document.getElementById("todoscte").checked == true) {
                    cali.item(i).checked = true;
                    document.getElementById("todoscte").value = 1;
                } else {
                    cali.item(i).checked = false;
                    document.getElementById("todoscte").value = 0;
                }
            }
        }

        function checktodosn() {
            cali = document.getElementsByName('nctes[]');
            for (var i = 0; i < cali.length; i++) {
                if (document.getElementById("todoscten").checked == true) {
                    cali.item(i).checked = true;
                    document.getElementById("todoscten").value = 1;
                } else {
                    cali.item(i).checked = false;
                    document.getElementById("todoscten").value = 0;
                }
            }
        }
    </script>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'info']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'info']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onclick="location.href='cont-validarsaldos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Agenda</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('info-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="excel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar CSV</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='cont-gestioninformecgr.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atrás</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>
    <form name="form2" action="cont-validarsaldos.php" method="post" enctype="multipart/form-data">
        <div class="loading" id="divcarga"><span>Cargando...</span></div>
        <?php
        $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
        if (\App\LegacyNumber::of($_POST['reglas']) == 1) {
            $chkchip = " checked";
        } else {
            $chkchip = " ";
        }
        if (!$_POST['oculto']) {
            $_POST['pasos'] = 1;
            $_POST['oculto'] = 1;
        }
        $vact = (int) $vigusu;
        //*** PASO 2
        $sqlr = "select *from configbasica where estado='S'";
        $res = mysqli_query($linkbd_v7, $sqlr);
        while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
            $_POST['nitentidad'] = $row[0];
            $_POST['entidad'] = $row[1];
            $_POST['codent'] = $row[8];
        }
        ?>
        <input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>">
        <input type="hidden" name="pasos" id="pasos" value="<?php echo $_POST['pasos']; ?>">
        <input type="hidden" name="periodo" id="periodo" value="<?php echo $_POST['periodo']; ?>">
        <table class="inicio" align="center">
            <tr>
                <td class="titulos" colspan="10">Consolidacion CHIP</td>
                <td class="cerrar" style="width:7%;"><a href="info-principal.php">&nbsp;Cerrar</a></td>
            </tr>
            <tr>
                <td class="saludo3" style="width:6%;">Vigencia:</td>
                <td style="width:11%;">
                    <?php
                    if (\App\LegacyNumber::of($_POST['pasos']) > 1) {
                        echo "<input type='text' name='vigencias' value='" . $_POST['vigencias'] . "' style='width:98%;' readonly>";
                    } else {
                        echo "
								<select name='vigencias' id='vigencias' style='width:98%;'>
									<option value=''>Sel..</option>";
                        $vact = $vact + 1;
                        for ($x = $vact; $x >= $vact - 3; $x--) {
                            if ($x == $_POST['vigencias']) {
                                echo "<option  value='$x' SELECTED>$x</option>";
                            } else {
                                echo "<option value='$x'>$x</option>";
                            }
                        }
                        echo "</select>";
                    }
                    ?>
                </td>
                <td class="saludo3" style="width:6%;">Periodo:</td>
                <td style="width:14%;">
                    <?php
                    if (\App\LegacyNumber::of($_POST['pasos']) > 1) {
                        $sqlr = "Select * from chip_periodos  where id='" . $_POST['periodos'] . "'";
                        $resp = mysqli_query($linkbd_v7, $sqlr);
                        while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
                            $_POST['nperiodo'] = $row[0];
                            $_POST['periodo'] = $row[1];
                            $_POST['cperiodo'] = $row[2];
                        }
                        echo "<input type='hidden' name='periodos' value='" . $_POST['periodos'] . "'>";
                    } else {
                        echo "
								<select name='periodos' id='periodos' onChange='validar()' style='width:45%;'>
									<option value=''>Sel..</option>";
                        $sqlr = "Select * from chip_periodos  where estado='S' order by id";
                        $resp = mysqli_query($linkbd_v7, $sqlr);
                        while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
                            if ($row[0] == $_POST['periodos']) {
                                echo "<option value=$row[0] SELECTED>$row[2]</option>";
                                $_POST['nperiodo'] = $row[0];
                                $_POST['periodo'] = $row[1];
                                $_POST['cperiodo'] = $row[2];
                            } else {
                                echo "<option value=$row[0]>$row[2]</option>";
                            }
                        }
                        echo "</select>";
                    }
                    ?>
                    <input type="hidden" name="periodo" value="<?php echo $_POST['periodo']; ?>" />
                    <input type="hidden" name="nperiodo" value="<?php echo $_POST['nperiodo']; ?>" />
                    <input type="text" name="cperiodo" value="<?php echo $_POST['cperiodo']; ?>" style="width:45%;"
                        readonly />
                </td>
                <td></td>
                <td class="saludo3" style="width:11%;">Codigo Entidad</td>
                <td><input name="codent" type="text" value="<?php echo $_POST['codent']; ?>"></td>
            </tr>
            <tr>
                <td class="saludo3">Nit:</td>
                <td>
                    <input type="hidden" name="nivel" value="4">
                    <input type="hidden" name="genbal" value=" <?php echo $_POST['genbal']; ?>" />
                    <input type="text" name="nitentidad" value="<?php echo $_POST['nitentidad']; ?>" style="width:98%;"
                        readonly />
                </td>
                <td class="saludo3">Entidad:</td>
                <td colspan="3">
                    <input type="text" name="entidad" value="<?php echo $_POST['entidad']; ?>" style="width:100%;"
                        readonly />
                </td>
                <td colspan="2">
                    <input type="button" name="genera" value=" Generar " onClick="generar()" />
                </td>
            </tr>
        </table>
        <div class="subpantallap" style="height:62.2%; width:99.6%; overflow-x:hidden;">
            <?php
            $oculto = $_POST['oculto'];
            $critconscierre = '';
            if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
                $sqlrcc = "select id_cc from centrocosto where entidad='N'";
                $rescc = mysqli_query($linkbd_v7, $sqlrcc);
                while ($rowcc = $rescc instanceof \mysqli_result ? mysqli_fetch_row($rescc) : null) {
                    $critcons2 .= " and comprobante_det.centrocosto <> '$rowcc[0]' ";
                }

                $critconscierre = " and comprobante_det.tipo_comp <> 13 ";

                $_POST['cuenta1'] = '1';
                $_POST['cuenta2'] = '9999999999999';
                $horaini = date('h:i:s');
                $niveles = [];
                $sqlr = "Select * from nivelesctas  where estado='S' order by id_nivel";
                $resp = mysqli_query($linkbd_v7, $sqlr);
                while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
                    $niveles[] = $row[4];
                }
                $mes1 = substr($_POST['periodo'], 1, 2);
                $mes2 = substr($_POST['periodo'], 3, 2);
                $_POST['fecha'] = '01' . '/' . $mes1 . '/' . $_POST['vigencias'];
                $_POST['fecha2'] = intval(date("t", $mes2)) . '/' . $mes2 . '/' . $_POST['vigencias'];
                preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
                $fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
                $fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
                $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                $fechafa2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
                $f1 = $fechafa2;
                $f2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
                $fechafa = $_POST['vigencias'] . "-01-01";
                $fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));
                //Borrar el balance de prueba anterior
                $sqlr2 = "select distinct digitos, posiciones from nivelesctas where estado='S' ORDER BY id_nivel DESC ";
                $resn = mysqli_query($linkbd_v7, $sqlr2);
                $rown = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null;
                $nivmax = $rown[0];
                $dignivmax = $rown[1];
                //TRIMESTRE Y VIGENCIA CHIP
                $arrper = ['', 'Ene-Mar', 'Abr-Jun', 'Jul-Sep', 'Oct-Dic'];
                if ($_POST['nperiodo'] != "") {
                    if (\App\LegacyNumber::of($_POST['nperiodo']) > 1) {
                        $trimchip = \App\LegacyNumber::of($_POST['nperiodo']) - 1;
                        $vigchip = $_POST['vigencias'];
                    } else {
                        $trimchip = 4;
                        $vigchip = \App\LegacyNumber::of($_POST['vigencias']) - 1;
                    }
                }
                //FIN CHIP
                echo "<table class='inicio' >
						<tr>
							<td colspan='5' class='titulos'>Validar Saldos - Valores en miles</td>
						</tr>
						<tr>
							<td class='titulos2' width='10%' align='center'>Cuenta</td>
							<td class='titulos2' width='40%' align='center'>Nombre</td>
							<td class='titulos2' width='20%' align='center'>Saldo Inicial Balance " . $arrper[$_POST['nperiodo']] . " " . $_POST['vigencias'] . " </td>
							<td class='titulos2' width='15%' align='center'>Saldo Final CHIP " . $arrper[$trimchip] . " " . $vigchip . "</td>
							<td class='titulos2' width='15%' align='center'>Diferencia</td>
						</tr>
						<input type='hidden' name='nomperi' id='nomperi' value='" . $arrper[$trimchip] . "'/>
						<input type='hidden' name='vigeperi' id='vigeperi' value='" . $vigchip . "'/>
						";

                //$linkbd=conectar_bd();
                $bases = [];
                $usuariosBase = [];
                foreach (\App\TenantNetwork::members(['in_accounting_consolidation' => true]) as $rowBases) {
                    array_push($bases, $rowBases['base']);
                    array_push($usuariosBase, $rowBases['usuario']);
                }
                $tam = $niveles[\App\LegacyNumber::of($_POST['nivel']) - 1];
                $crit1 = " and left(cuenta,$tam)>='" . $_POST['cuenta1'] . "' and left(cuenta,$tam)<='" . $_POST['cuenta2'] . "'";
                $sqlr2 = "select distinct cuenta from cuentasaldos where trimestre='$trimchip' and vigencia='$vigchip' order by cuenta ";
                $rescta = mysqli_query($linkbd_v7, $sqlr2);
                $i = 0;
                $pctas = [];
                $pctasb[] = [];
                while ($row = $rescta instanceof \mysqli_result ? mysqli_fetch_row($rescta) : null) {
                    $pctas[] = $row[0];
                    $pctasb["$row[0]"][0] = $row[0];
                    $pctasb["$row[0]"][1] = 0;
                    $pctasb["$row[0]"][2] = 0;
                    $pctasb["$row[0]"][3] = 0;
                    $pctasb["$row[0]"][4] = '';
                }
                $rescta instanceof \mysqli_result ? mysqli_free_result($rescta) : null;
                $tam = $niveles[\App\LegacyNumber::of($_POST['nivel']) - 1];
                //echo "tc:".count($pctas);
                //******MOVIMIENTOS PERIODO
                $sqlr3 = "SELECT DISTINCT
					SUBSTR(comprobante_det.cuenta,1,$tam),
					sum(comprobante_det.valdebito),
					sum(comprobante_det.valcredito),
					comprobante_cab.fecha
					FROM comprobante_det, comprobante_cab
					WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
					AND comprobante_det.numerotipo = comprobante_cab.numerotipo
					AND comprobante_cab.estado = 1
					AND (   comprobante_det.valdebito > 0
					OR comprobante_det.valcredito > 0)
					AND comprobante_cab.fecha BETWEEN '$fechaf1' AND '$fechaf2'
					AND comprobante_det.tipo_comp <> 7 AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 101 AND comprobante_det.tipo_comp <> 103 AND comprobante_det.tipo_comp<>104 AND comprobante_det.tipo_comp <> 19
					AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
                    $critconscierre
					AND comprobante_det.centrocosto like '%$_POST[cc]%'
					GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
					ORDER BY comprobante_det.cuenta";

                foreach ($bases as $key => $base) {
                    $linkmulti = conectar_Multi($base, $usuariosBase[$key]);
                    $linkmulti->set_charset("utf8");
                    $res = mysqli_query($linkmulti, $sqlr3);
                    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                        $pctasb["$row[0]"][0] = $row[0];
                        $pctasb["$row[0]"][2] += $row[1];
                        $pctasb["$row[0]"][3] += $row[2];
                    }
                }
                //$res=mysql_query($sqlr3,$linkbd);
                // echo $sqlr3;
                /*while ($row =mysql_fetch_row($res))
                               {
                                   $pctasb["$row[0]"][0]=$row[0];
                                   $pctasb["$row[0]"][2]=$row[1];
                                   $pctasb["$row[0]"][3]=$row[2];
                                   $pctasb["$row[0]"][4]=$row[3];
                               }*/

                //centrtal
                /* $res = mysqli_query($linkbd_v7, $sqlr3);
                               while ($row =mysqli_fetch_row($res))
                               {
                                   $pctasb["$row[0]"][0]=$row[0];
                                   $pctasb["$row[0]"][2]=$row[1];
                                   $pctasb["$row[0]"][3]=$row[2];
                                   $pctasb["$row[0]"][4]=$row[3];
                               }

                               //concejo
                               $res = mysqli_query($linkbd_concejo_v7, $sqlr3);
                               while ($row =mysqli_fetch_row($res))
                               {
                                   $pctasb["$row[0]"][0]=$row[0];
                                   $pctasb["$row[0]"][2]+=$row[1];
                                   $pctasb["$row[0]"][3]+=$row[2];
                                   $pctasb["$row[0]"][4]+=$row[3];
                               }

                               //personeria
                               $res = mysqli_query($linkbd_personeria_v7, $sqlr3);
                               while ($row =mysqli_fetch_row($res))
                               {
                                   $pctasb["$row[0]"][0]=$row[0];
                                   $pctasb["$row[0]"][2]+=$row[1];
                                   $pctasb["$row[0]"][3]+=$row[2];
                                   $pctasb["$row[0]"][4]+=$row[3];
                               }

                               //servicios publicos
                               $res = mysqli_query($linkbd_servicios_v7, $sqlr3);
                               while ($row =mysqli_fetch_row($res))
                               {
                                   $pctasb["$row[0]"][0]=$row[0];
                                   $pctasb["$row[0]"][2]+=$row[1];
                                   $pctasb["$row[0]"][3]+=$row[2];
                                   $pctasb["$row[0]"][4]+=$row[3];
                               }

                               //Regalias
                               $res = mysqli_query($linkbd_regalias_v7, $sqlr3);
                               while ($row =mysqli_fetch_row($res))
                               {
                                   $pctasb["$row[0]"][0]=$row[0];
                                   $pctasb["$row[0]"][2]+=$row[1];
                                   $pctasb["$row[0]"][3]+=$row[2];
                                   $pctasb["$row[0]"][4]+=$row[3];
                               } */

                //**** SALDO INICIAL ***
                $sqlr3 = "SELECT DISTINCT
					SUBSTR(comprobante_det.cuenta,1,$tam),
					sum(comprobante_det.valdebito)-
					sum(comprobante_det.valcredito),
					comprobante_cab.fecha
					FROM comprobante_det, comprobante_cab
					WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
					AND comprobante_det.numerotipo = comprobante_cab.numerotipo
					AND comprobante_cab.estado = 1
					AND (   comprobante_det.valdebito > 0
					OR comprobante_det.valcredito > 0)
					AND comprobante_det.tipo_comp = 102 " . $critcons2 . "
					AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
					AND comprobante_det.centrocosto like '%$_POST[cc]%'
					GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
					ORDER BY comprobante_det.cuenta";

                foreach ($bases as $key => $base) {

                    $linkmulti = conectar_Multi($base, $usuariosBase[$key]);
                    $linkmulti->set_charset("utf8");
                    $res = mysqli_query($linkmulti, $sqlr3);
                    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                        $pctasb["$row[0]"][0] = $row[0];
                        $pctasb["$row[0]"][1] += $row[1];
                    }
                }

                /*$res=mysql_query($sqlr3,$linkbd);
                               while ($row =mysql_fetch_row($res))
                               {
                                   $pctasb["$row[0]"][0]=$row[0];
                                   $pctasb["$row[0]"][1]=$row[1];
                                   $pctasb["$row[0]"][4]=$row[2];
                               }*/

                //centrtal
                /* $res = mysqli_query($linkbd_v7, $sqlr3);
                               while ($row =mysqli_fetch_row($res))
                               {
                                   $pctasb["$row[0]"][0]=$row[0];
                                   $pctasb["$row[0]"][1]=$row[1];
                                   $pctasb["$row[0]"][4]=$row[2];
                               }
                               //concejo
                               $res = mysqli_query($linkbd_concejo_v7, $sqlr3);
                               while ($row =mysqli_fetch_row($res))
                               {
                                   $pctasb["$row[0]"][0]=$row[0];
                                   $pctasb["$row[0]"][1]+=$row[1];
                                   $pctasb["$row[0]"][4]=$row[2];
                               }
                               //personeria
                               $res = mysqli_query($linkbd_personeria_v7, $sqlr3);
                               while ($row =mysqli_fetch_row($res))
                               {
                                   $pctasb["$row[0]"][0]=$row[0];
                                   $pctasb["$row[0]"][1]+=$row[1];
                                   $pctasb["$row[0]"][4]=$row[2];
                               }
                               //servicios publicos
                               $res = mysqli_query($linkbd_servicios_v7, $sqlr3);
                               while ($row =mysqli_fetch_row($res))
                               {
                                   $pctasb["$row[0]"][0]=$row[0];
                                   $pctasb["$row[0]"][1]+=$row[1];
                                   $pctasb["$row[0]"][4]=$row[2];
                               }
                               //servicios publicos
                               $res = mysqli_query($linkbd_regalias_v7, $sqlr3);
                               while ($row =mysqli_fetch_row($res))
                               {
                                   $pctasb["$row[0]"][0]=$row[0];
                                   $pctasb["$row[0]"][1]+=$row[1];
                                   $pctasb["$row[0]"][4]=$row[2];
                               } */


                //*******MOVIMIENTOS PREVIOS PERIODO
                if ($fechafa2 >= '2018-01-01') {
                    $fecini = '2018-01-01';
                    $sqlr3 = "SELECT DISTINCT
						SUBSTR(comprobante_det.cuenta,1,$tam),
						sum(comprobante_det.valdebito)-
						sum(comprobante_det.valcredito),
						comprobante_cab.fecha
						FROM comprobante_det, comprobante_cab
						WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
						AND comprobante_det.numerotipo = comprobante_cab.numerotipo
						AND comprobante_cab.estado = 1
						AND (comprobante_det.valdebito > 0
						OR comprobante_det.valcredito > 0)
						AND comprobante_det.tipo_comp <> 100
						AND comprobante_det.tipo_comp <> 101
						AND comprobante_det.tipo_comp <> 103
						AND comprobante_det.tipo_comp <> 102
						AND comprobante_det.tipo_comp <> 104
						AND comprobante_det.tipo_comp <> 19
						AND comprobante_det.tipo_comp <> 7  " . $critcons . "  " . $critcons2 . "
						AND comprobante_cab.fecha BETWEEN '$fecini' AND '$fechafa2'
						AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
						AND comprobante_det.centrocosto like '%$_POST[cc]%'
						GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
						ORDER BY comprobante_det.cuenta";

                    foreach ($bases as $key => $base) {

                        $linkmulti = conectar_Multi($base, $usuariosBase[$key]);
                        $linkmulti->set_charset("utf8");
                        $res = mysqli_query($linkmulti, $sqlr3);
                        while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                            $pctasb["$row[0]"][0] = $row[0];
                            $pctasb["$row[0]"][1] += $row[1];
                        }
                    }
                    //echo $sqlr3;
                    /*$res=mysql_query($sqlr3,$linkbd);
                                      //  sort($pctasb[]);
                                      while ($row =mysql_fetch_row($res))
                                      {
                                          $pctasb["$row[0]"][0]=$row[0];
                                          $pctasb["$row[0]"][1]+=$row[1];
                                          $pctasb["$row[0]"][4]=$row[2];
                                      } */

                    //centrtal
                    /* $res = mysqli_query($linkbd_v7, $sqlr3);
                                      while ($row =mysqli_fetch_row($res))
                                      {
                                          $pctasb["$row[0]"][0]=$row[0];
                                          $pctasb["$row[0]"][1]+=$row[1];
                                          $pctasb["$row[0]"][4]=$row[2];
                                      }

                                      //concejo
                                      $res = mysqli_query($linkbd_concejo_v7, $sqlr3);
                                      while ($row =mysqli_fetch_row($res))
                                      {
                                          $pctasb["$row[0]"][0]=$row[0];
                                          $pctasb["$row[0]"][1]+=$row[1];
                                          $pctasb["$row[0]"][4]=$row[2];
                                      }
                                      //personeria
                                      $res = mysqli_query($linkbd_personeria_v7, $sqlr3);
                                      while ($row =mysqli_fetch_row($res))
                                      {
                                          $pctasb["$row[0]"][0]=$row[0];
                                          $pctasb["$row[0]"][1]+=$row[1];
                                          $pctasb["$row[0]"][4]=$row[2];
                                      }
                                      //servicios publicos
                                      $res = mysqli_query($linkbd_servicios_v7, $sqlr3);
                                      while ($row =mysqli_fetch_row($res))
                                      {
                                          $pctasb["$row[0]"][0]=$row[0];
                                          $pctasb["$row[0]"][1]+=$row[1];
                                          $pctasb["$row[0]"][4]=$row[2];
                                      }

                                      //Regalias
                                      $res = mysqli_query($linkbd_regalias_v7, $sqlr3);
                                      while ($row =mysqli_fetch_row($res))
                                      {
                                          $pctasb["$row[0]"][0]=$row[0];
                                          $pctasb["$row[0]"][1]+=$row[1];
                                          $pctasb["$row[0]"][4]=$row[2];
                                      } */
                }
                for ($y = 0; $y < $_POST['nivel']; $y++) {
                    if (!isset($niveles[$y - 1])) {
                        continue;
                    }
                    $lonc = count($pctasb);
                    $k = 0;
                    foreach ($pctasb as $k => $valores) {
                        if (strlen($pctasb[$k][0]) >= $niveles[$y - 1]) {
                            $ncuenta = substr($pctasb[$k][0], 0, $niveles[$y - 1]);
                            if ($ncuenta != '') {
                                $pctasb["$ncuenta"][0] = $ncuenta;
                                $pctasb["$ncuenta"][1] += $pctasb[$k][1];
                                $pctasb["$ncuenta"][2] += $pctasb[$k][2];
                                $pctasb["$ncuenta"][3] += $pctasb[$k][3];
                                $pctasb["$ncuenta"][4] = (float) ($pctasb["$ncuenta"][4] ?? 0) + (float) ($pctasb[$k][4] ?? 0);
                            }
                        }
                        $k++;
                    }
                }
                $sqlr = "create  temporary table usr_session (id int(11),cuenta varchar(20),nombrecuenta varchar(100),saldoinicial double,debito double,credito double,saldofinal double, fecha date)";
                mysqli_query($linkbd_v7, $sqlr);
                $i = 1;
                foreach ($pctasb as $k => $valores) {
                    $saldofinal = $pctasb[$k][1] + $pctasb[$k][2] - $pctasb[$k][3];
                    //$nomc=existecuenta($pctasb[$k][0]);
                    //if($nomc=="")
                    //echo $pctasb[$k][0]."<br>";
                    $nomc = existecuentanicsp($pctasb[$k][0]);
                    $sqlr = "insert into usr_session (id,cuenta,nombrecuenta,saldoinicial,debito,credito,saldofinal, fecha) values($i,'" . $pctasb[$k][0] . "','" . $nomc . "','" . $pctasb[$k][1] . "','" . $pctasb[$k][2] . "','" . $pctasb[$k][3] . "','" . $saldofinal . "','" . $pctasb[$k][4] . "')";
                    mysqli_query($linkbd_v7, $sqlr);
                    $i += 1;
                    //echo "<br>cuenta:".$pctasb[$k][0]."  ".$pctasb[$k][1]."  ".$pctasb[$k][2]."  ".$pctasb[$k][3];
                }
                $sqlr = "select id,cuenta, nombrecuenta, sum(saldoinicial), sum(debito), sum(credito), sum(saldofinal), fecha from usr_session group by cuenta order by cuenta";
                $res = mysqli_query($linkbd_v7, $sqlr);
                $_POST['tsaldoant'] = 0;
                $_POST['tdebito'] = 0;
                $_POST['tcredito'] = 0;
                $_POST['tsaldofinal'] = 0;
                $cuentachipno = [];
                $co = 'saludo1a';
                $co2 = 'saludo2';
                while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {

                    if (strlen($row[1]) == 6 || strlen($row[1]) == 7) {
                        $sqlrchip = "select count(*) from chipcuentas where cuenta=$row[1]";
                        $reschip = mysqli_query($linkbd_v7, $sqlrchip);
                        $rowchip = $reschip instanceof \mysqli_result ? mysqli_fetch_row($reschip) : null;
                        if ($rowchip[0] == 0) {
                            $cuentachipno[] = $row[1];
                        }
                    }
                    $negrilla = "style='font-weight:bold'";
                    //echo $row[1]."<br>";
                    if ($niveles[\App\LegacyNumber::of($_POST['nivel']) - 1] == strlen($row[1]) || strlen($row[1]) == 7) {
                        $negrilla = " ";
                        $_POST['tsaldoant'] = \App\LegacyNumber::of($_POST['tsaldoant']) + ($row[3]);
                        $_POST['tdebito'] = \App\LegacyNumber::of($_POST['tdebito']) + ($row[4]);
                        $_POST['tcredito'] = \App\LegacyNumber::of($_POST['tcredito']) + ($row[5]);
                        $_POST['tsaldofinal'] = \App\LegacyNumber::of($_POST['tsaldofinal']) + ($row[6]);
                    }
                    $sqlc = "select * from cuentasaldos where cuenta='$row[1]' and trimestre='$trimchip' and vigencia='$vigchip'";

                    $resc = mysqli_query($linkbd_v7, $sqlc);
                    $rowc = $resc instanceof \mysqli_result ? mysqli_fetch_array($resc) : null;
                    //$miles=$row[3]/1000;
                    $miles = $row[3];
                    $var1 = number_format(round((float) $miles, 2), 2, ",", ".");
                    $var2 = number_format(round((float) ($rowc[2] ?? 0), 2), 2, ",", ".");
                    $var1 = str_replace(',', '.', str_replace('.', '', $var1));
                    $var2 = str_replace(',', '.', str_replace('.', '', $var2));
                    if ((strlen($row[1]) == 6 || strlen($row[1]) == 7) && (round($var1, 2) != round($var2, 2))) {
                        $estilo = 'background-color:yellow;';

                        if ((round($var1, 2) < 0 && round($var2, 2) > 0) || (round($var1, 2) > 0 && round($var2, 2) < 0)) {
                            $dif = round($var1, 2) + round($var2, 2);
                        } else {
                            $dif = round($var1, 2) - round($var2, 2);
                        }
                    }
                    /*if((strlen($row[1])==6)&&(round($var1,0)!=round($var2,0)))
                                      {
                                          $estilo='background-color:yellow;';
                                          $dif=round($var1,0) - round($var2,0);
                                      }*/ else {
                        $estilo = "";
                        $dif = 0;
                    }
                    $signo = cuenta_colocar_signo($row[1]);

                    //$miles=abs($miles);
                    //$miles=$miles*$signo;
                    $rowc[2] = abs(($rowc[2] ?? '') === '' ? 0 : $rowc[2]);
                    $rowc[2] = $rowc[2] * $signo;
                    $dif = $dif * $signo;

                    echo "<tr class='$co' style='text-transform:uppercase; $estilo'  >
							<td $negrilla>$row[1]</td>
							<td $negrilla>$row[2]</td>
							<td $negrilla align='right'>" . number_format(round((float) $miles, 2, \RoundingMode::HalfAwayFromZero), 2, ",", ".") . "</td>
							<td $negrilla align='right'>" . number_format((float) ($rowc[2] ?? 0), 2, ",", ".") . "</td>
							<td $negrilla align='right'>" . number_format((float) ($dif ?? 0), 2, ",", ".") . "</td>";
                    echo "
								<input type='hidden' name='dcuentas[]' value= '" . $row[1] . "'>
								<input type='hidden' name='dncuentas[]' value= '" . $row[2] . "'>
								<input type='hidden' name='dsaldoant[]' value= '" . $row[3] . "'>
								<input type='hidden' name='dsaldochip[]' value= '" . $rowc[2] . "'>
								<input type='hidden' name='dsaldif[]' value= '" . $dif . "'>
							</td>
						</tr>";
                    $aux = $co;
                    $co = $co2;
                    $co2 = $aux;
                    $i = 1 + $i;
                }
                //$sqld="SELECT cuenta, count(*) as total FROM (SELECT cuenta FROM cuentasaldos UNION ALL SELECT cuenta FROM usr_session WHERE fecha BETWEEN '$fechaf1' AND '$fechaf2') as list GROUP BY cuenta HAVING total=1";
                $sqld = "SELECT cuenta, count(*) as total FROM ( SELECT cuenta FROM usr_session  NOT IN (SELECT cuenta FROM cuentasaldos)) as list GROUP BY cuenta HAVING total=1";
                $resd = mysqli_query($linkbd_v7, $sqld);
                if (($resd instanceof \mysqli_result ? mysqli_num_rows($resd) : null) != 0) {
                    echo "<table class='inicio' >
							<tr>
								<td colspan='5' class='titulos'>Cuentas Faltantes</td>
							</tr>
							<tr>
								<td class='titulos2' width='10%' align='center'>Cuenta</td>
							</tr>";
                    while ($wd = $resd instanceof \mysqli_result ? mysqli_fetch_array($resd) : null) {
                        echo "<tr class='$co'>
								<td class='$co' align='right'>" . $wd[0] . "</td>
							</tr>";
                    }
                    echo "</table>";
                }
                echo "
					<tr></tr>
					<tr class='$co' style='background-color:#33FFC4;'>
							<td colspan='2'></td>
							<td class='$co' style='background-color:#33FFC4;' align='right'>" . number_format((float) ($_POST['tsaldoant'] ?? 0), 2, ".", ",") . "
								<input type='hidden' name='tsaldoant' value= '$_POST[tsaldoant]'>
							</td>
							<td class='$co' style='background-color:#33FFC4;' align='right'>
								<input type='hidden' name='tsaldofinal' value= '$_POST[tsaldofinal]'>
							</td>
							<td style='background-color:#33FFC4;'></td>
				</tr>";
                $horafin = date('h:i:s');
                echo "<DIV class='ejemplo'>INICIO:$horaini FINALIZO: $horafin</DIV>";
            }
            echo "<script> sumarconc();</script> <script>document.getElementById('divcarga').style.display='none';</script>";
            ?>
        </div>


        <!--	<div class='inicio'>Formato CHIP da Click <a href="<?php //echo "archivos/".$_SESSION[usuario]."chip-$_POST[periodo].csv"; 
                                                                    ?>" target="_blank"><img src="imagenes/csv.png"  alt="csv"></a> </div>-->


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