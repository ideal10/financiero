<?php

    require_once './comun.inc';
    require './funciones.inc';
 
    session_start();

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $maxVersion = ultimaVersionGastosCCPET();

    $out = array('error' => false);

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }
    
    if($action == 'show'){

        $rubrosInicial = [];
        $rubrosAd = [];
        $rubrosTrasladosCred = [];
        $accounts = [];
        $fuentes = [];

        $vigencia = '2023';

        $sqlrIni = "SELECT DISTINCT cuenta, fuente FROM ccpetinicialgastosfun WHERE vigencia = '".$vigencia."'";
        $resIni = mysqli_query($linkbd, $sqlrIni);
        while($rowIni = mysqli_fetch_row($resIni)){
            $rubro = '';
            $rubroNom = [];
            $rubro = $rowIni[0]."-".$rowIni[1];
            /* $nombre = buscacuentaccpetgastos($rowIni[0], $maxVersion)." - ".buscaNombreFuenteCCPET($rowIni[1]); */
            array_push($rubroNom, $rubro);
            array_push($rubrosInicial, $rubroNom);
        }

        $sqlrAd = "SELECT DISTINCT cuenta, fuente FROM ccpet_adiciones WHERE vigencia = '".$vigencia."' AND cuenta != '' AND tipo_cuenta = 'G'";
        $respAd = mysqli_query($linkbd, $sqlrAd);
        while($rowAd = mysqli_fetch_row($respAd)){
            $rubro = '';
            $rubroNom = [];
            $rubro = $rowAd[0]."-".$rowAd[1];
            /* $nombre = buscacuentaccpetgastos($rowAd[0], $maxVersion)." - ".buscaNombreFuenteCCPET($rowAd[1]); */
            array_push($rubroNom, $rubro);
            array_push($rubrosAd, $rubroNom);
        }

        $sqlrTrasladosCred = "SELECT DISTINCT cuenta, fuente FROM ccpet_traslados WHERE vigencia = '".$vigencia."' AND cuenta != '' AND tipo = 'C'";
        $respTrasladosCred = mysqli_query($linkbd, $sqlrTrasladosCred);
        while($rowTrasladosCred = mysqli_fetch_row($respTrasladosCred)){
            $rubro = '';
            $rubroNom = [];
            $rubro = $rowTrasladosCred[0]."-".$rowTrasladosCred[1];
            /* $nombre = buscacuentaccpetgastos($rowTrasladosCred[0], $maxVersion)." - ".buscaNombreFuenteCCPET($rowTrasladosCred[1]); */
            array_push($rubroNom, $rubro);
            array_push($rubrosTrasladosCred, $rubroNom);
        }

        $sqlrAccounts = "SELECT codigo, nombre, tipo FROM cuentasccpet WHERE version = $maxVersion AND SUBSTRING(codigo, 1, 3) != '2.3'";
        $respAccounts = mysqli_query($linkbd, $sqlrAccounts);
        while($rowAccounts = mysqli_fetch_row($respAccounts)){
            array_push($accounts, $rowAccounts);
        }

        $sqlrFuentes = "SELECT codigo_fuente, nombre FROM ccpet_fuentes_cuipo";
        $respFuentes = mysqli_query($linkbd, $sqlrFuentes);
        while($rowFuentes = mysqli_fetch_row($respFuentes)){
            array_push($fuentes, $rowFuentes);
        }

        $out['rubrosInicial'] = $rubrosInicial;
        $out['rubrosAd'] = $rubrosAd;
        $out['rubrosTrasladosCred'] = $rubrosTrasladosCred;
        $out['accounts'] = $accounts;
        $out['fuentes'] = $fuentes;

    }

    if($action == 'guardarOrdenPresu'){
       
        $user = $_SESSION['nickusu'];
        $ordenPresu = $_POST['orden'];
        $consecutivo = 0;
        $sqlr = "DELETE FROM ccpet_parametros";
        mysqli_query($linkbd, $sqlr);

        $sqlrI = "INSERT INTO ccpet_parametros (orden, user) VALUES ('".$ordenPresu."', '".$user."')";
        mysqli_query($linkbd, $sqlrI);
        
        $out['insertaBien'] = true;
        

    }

    header("Content-type: application/json");
    echo json_encode($out);
    die();