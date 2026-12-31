<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();

    require_once '../../comun.inc';
    require '../../funciones.inc';
 
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    $maxVersion = ultimaVersionIngresosCCPET();

    $out = ['error' => false];

    $action = "show";

    if(isset($_GET['action'])){
        $action = $_GET['action'];
    }

    
    
    if($action == 'show'){

        $rubrosInicial = [];
        $accounts = [];
        $fuentes = [];
        $secciones = [];

        $vigencia = $_POST['vigencia'];
        $seccion = $_POST['seccion'];

        $sqlrIni = "SELECT DISTINCT cuenta, fuente, seccion_presupuestal FROM ccpetinicialing WHERE vigencia = '".$vigencia."' AND seccion_presupuestal = '".$seccion."'";
        $resIni = mysqli_query($linkbd, $sqlrIni);
        while($rowIni = $resIni instanceof \mysqli_result ? mysqli_fetch_row($resIni) : null){
            $rubro = '';
            $rubroNom = [];
            $rubro = $rowIni[0]."_".$rowIni[1]."_".$rowIni[2];
            /* $nombre = buscacuentaccpetgastos($rowIni[0], $maxVersion)." - ".buscaNombreFuenteCCPET($rowIni[1]); */
            array_push($rubroNom, $rubro);
            array_push($rubrosInicial, $rubroNom);
        }

        $sqlrAd = "SELECT DISTINCT cuenta, fuente, seccion_presupuestal FROM ccpet_adiciones WHERE vigencia = '".$vigencia."' AND seccion_presupuestal = '".$seccion."' AND cuenta != '' AND tipo_cuenta = 'I'";
        $respAd = mysqli_query($linkbd, $sqlrAd);
        while($rowAd = $respAd instanceof \mysqli_result ? mysqli_fetch_row($respAd) : null){
            $rubro = '';
            $rubroNom = [];
            $rubro = $rowAd[0]."_".$rowAd[1]."_".$rowAd[2];
            /* $nombre = buscacuentaccpetgastos($rowAd[0], $maxVersion)." - ".buscaNombreFuenteCCPET($rowAd[1]); */
            array_push($rubroNom, $rubro);
            array_push($rubrosInicial, $rubroNom);
        }

        $sqlrEjecucion = "SELECT tsad.rubro, tsad.fuente, tsad.clasificacion FROM tesoreservas AS tsa, tesoreservas_det AS tsad WHERE tsa.estado = 'S' AND tsa.id = tsad.id_reserva AND tsa.vigencia = '".$vigencia."' AND tsad.clasificacion = '".$seccion."' UNION SELECT tsad.rubro, tsad.fuente, tsad.seccion_presupuestal FROM tesosuperavit AS tsa, tesosuperavit_det AS tsad WHERE tsa.estado = 'S' AND tsa.id = tsad.id_tesosuperavit AND tsa.vigencia = '".$vigencia."' AND tsad.seccion_presupuestal = '".$seccion."' UNION SELECT cuenta, fuente, seccion_presupuestal FROM pptorecibocajappto WHERE vigencia = '".$vigencia."' AND seccion_presupuestal = '".$seccion."' UNION SELECT cuenta, fuente, seccion_presupuestal FROM pptosinrecibocajappto WHERE vigencia = '".$vigencia."' AND seccion_presupuestal = '".$seccion."' UNION SELECT cuenta, fuente, seccion_presupuestal FROM pptonotasbanppto WHERE vigencia = '".$vigencia."' AND seccion_presupuestal = '".$seccion."' UNION SELECT cuenta, fuente, seccion_presupuestal FROM pptoingtranppto WHERE vigencia = '".$vigencia."' AND seccion_presupuestal = '".$seccion."' UNION SELECT cuenta, fuente, seccion_presupuestal FROM pptoretencionpago WHERE vigencia = '".$vigencia."' AND seccion_presupuestal = '".$seccion."' UNION SELECT cuenta, fuente, seccion_presupuestal FROM srv_recaudo_factura_ppto WHERE vigencia = '".$vigencia."' AND seccion_presupuestal = '".$seccion."'";

        $respEjecucion = mysqli_query($linkbd, $sqlrEjecucion);
        while($rowEjecucion = $respEjecucion instanceof \mysqli_result ? mysqli_fetch_row($respEjecucion) : null){
            $rubro = '';
            $rubroNom = [];
            $rubro = $rowEjecucion[0]."_".$rowEjecucion[1]."_".$rowEjecucion[2];
            array_push($rubroNom, $rubro);
            array_push($rubrosInicial, $rubroNom);
        }


        $sqlrAccounts = "SELECT 
                        IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) AS codigo, 
                        IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre,
                        tipo, nivel FROM cuentasingresosccpet WHERE version = $maxVersion";
        $respAccounts = mysqli_query($linkbd, $sqlrAccounts);
        while($rowAccounts = $respAccounts instanceof \mysqli_result ? mysqli_fetch_row($respAccounts) : null){
            array_push($accounts, $rowAccounts);
        }

        $sqlrFuentes = "SELECT codigo_fuente, nombre FROM ccpet_fuentes_cuipo";
        $respFuentes = mysqli_query($linkbd, $sqlrFuentes);
        while($rowFuentes = $respFuentes instanceof \mysqli_result ? mysqli_fetch_row($respFuentes) : null){
            array_push($fuentes, $rowFuentes);
        }

        $sqlrSecciones = "SELECT id_seccion_presupuestal, nombre FROM pptoseccion_presupuestal";
        $respSecciones = mysqli_query($linkbd, $sqlrSecciones);
        while($rowSecciones = $respSecciones instanceof \mysqli_result ? mysqli_fetch_row($respSecciones) : null){
            array_push($fuentes, $rowSecciones);
        }

        $sqlrSGR = "SELECT rubro, cuenta FROM rubros_cuentasing";
        $respSGR = mysqli_query($linkbd, $sqlrSGR);
        while($rowSGR = $respSGR instanceof \mysqli_result ? mysqli_fetch_row($respSGR) : null){
            $cuentaSelSGR[$rowSGR[0]] = $rowSGR[1];
        }

        $out['rubrosInicial'] = $rubrosInicial;
        $out['accounts'] = $accounts;
        $out['fuentes'] = $fuentes;
        $out['secciones'] = $secciones;
        $out['cuentaSelSGR'] = $cuentaSelSGR;
        
    }

    if($action == "buscaRubrosClasificador"){
        $clasificadorSelDet = [];

        if(isset($_POST['id_clasificador']) && $_POST['id_clasificador'] != ''){
            $id_clasificador = $_POST['id_clasificador'];
            $sqlr = "SELECT rubros, nombre, tipo FROM ccpet_clasificadorgastos_det WHERE id_clasificador = $id_clasificador AND tipo = 'C' ORDER BY rubros ASC";
            $res = mysqli_query($linkbd, $sqlr);
        
            while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                array_push($clasificadorSelDet, $row);
            }
        }
        $out['clasificadorSelDet'] = $clasificadorSelDet;
    }

    if($action == 'cargarCuentas'){

        $cuentasSGR = [];
        $sqlr = "SELECT * FROM cuentassgr ORDER BY id ASC";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($cuentasSGR, $row);
        }

        $out['cuentasSGR'] = $cuentasSGR;

    }


    if($action == 'filtrarCuentas'){

        $keywordCuenta=$_POST['keywordCuenta'];

        $cuentasSGR = [];

        $sqlr = "SELECT * FROM cuentassgr WHERE concat_ws(' ', codigo, nombre) LIKE '%$keywordCuenta%' ORDER BY id ASC";//echo $sqlr;
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($cuentasSGR, $row);
        }

        $out['cuentasSGR'] = $cuentasSGR;
    }

    if($action == 'cargarDetalleSectorial'){

        $tiposRecursosSGR = [];
        $sqlr = "SELECT * FROM ccpparametroscuipo WHERE tipo = '1' AND estado = 'S'";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($tiposRecursosSGR, $row);
        }

        $out['tiposRecursosSGR'] = $tiposRecursosSGR;

    }

    if($action == 'filtrarTiposRecursos'){

        $keywordTipoRecurso=$_POST['keywordTipoRecurso'];

        $tiposRecursosSGR = [];

        $sqlr = "SELECT * FROM ccpparametroscuipo WHERE concat_ws(' ', codigo, nombre) LIKE '%$keywordTipoRecurso%' AND tipo = '1' AND estado = 'S' ORDER BY id ASC";//echo $sqlr;
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($tiposRecursosSGR, $row);
        }

        $out['tiposRecursosSGR'] = $tiposRecursosSGR;
    }

    if($action == 'cargarTiposNorma'){

        $tercerosSGR = [];
        $sqlr = "SELECT * FROM ccpparametroscuipo WHERE tipo = '2' AND estado = 'S'";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($tercerosSGR, $row);
        }

        $out['tercerosSGR'] = $tercerosSGR;

    }

    if($action == 'filtrarTerceros'){

        $keywordTercero=$_POST['keywordTercero'];

        $tercerosSGR = [];

        $sqlr = "SELECT * FROM ccpparametroscuipo WHERE concat_ws(' ', codigo, nombre) LIKE '%$keywordTercero%' AND tipo = '2' AND estado = 'S' ORDER BY id ASC";//echo $sqlr;
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($tercerosSGR, $row);
        }

        $out['tercerosSGR'] = $tercerosSGR;
    }

    if($action == 'cargarFuentes'){

        $politicasPublicasSGR = [];
        $sqlr = "SELECT * FROM ccpparametroscuipo WHERE tipo = '3' AND estado = 'S' ORDER BY codigo ASC";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($politicasPublicasSGR, $row);
        }

        $out['politicasPublicasSGR'] = $politicasPublicasSGR;

    }

    if($action == 'filtrarPoliticasPublicas'){

        $keywordPoliticaPublica=$_POST['keywordPoliticaPublica'];

        $politicasPublicasSGR = [];

        $sqlr = "SELECT * FROM ccpparametroscuipo WHERE concat_ws(' ', codigo, nombre) LIKE '%$keywordPoliticaPublica%' AND tipo = '3' AND estado = 'S' ORDER BY codigo ASC";//echo $sqlr;
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($politicasPublicasSGR, $row);
        }

        $out['politicasPublicasSGR'] = $politicasPublicasSGR;
    }

    if($action == 'guardarCab'){

        $user = $_SESSION['nickusu'];
        $nombre = $_POST['nombre_clasificador'];

        date_default_timezone_set('America/Bogota');
        $fecha_creacion = date("Y-m-d");
        $estado = 1; 

        $sql = "INSERT INTO ccpet_clasificadorgastos_cab(nombre, estado,user, fecha_creacion) VALUES ('$nombre', '$estado', '$user', '$fecha_creacion')";
        $res = mysqli_query($linkbd, $sql);
        $id_cab = mysqli_insert_id($linkbd);
    
        $out['id_cab'] =  $id_cab;
    }

    if($action == 'guardarRubroSGR'){
      
        $sqlrVaciar = "TRUNCATE TABLE rubros_cuentasing";
        mysqli_query($linkbd, $sqlrVaciar);

        $user = $_SESSION['nickusu'];
        $fecha_mod = date("Y-m-d");

        $tam = count((array) $_POST["cuentasSGR"]);

        for($x = 0; $x < $tam; $x++){
            
            $sector = '';
            $fuente = '';
            $seccion = '';
            $programatico = '';
            $bpim = '';
            $opcion = '';
            $tipo = '';

            $partsRubro = explode("_", $_POST["rubros"][$x]);

            $fuente = $partsRubro[1];
            $seccion = $partsRubro[2];
            $programatico = substr($_POST["rubros"][$x], 0, 4);
            $bpim = $partsRubro[1];

            if($partsRubro[3] != ''){
                $opcion = $partsRubro[3];
            }

            $sqlrInsert = "INSERT INTO rubros_cuentasing(rubro, cuenta, fuente, seccion_presupuestal, user, fecha, opcion) VALUES ('".trim($_POST["rubros"][$x])."', '".trim($_POST["cuentasSGR"][$x])."', '".trim($fuente)."', '".trim($seccion)."', '".$user."', '".$fecha_mod."', '".$opcion."')";
            mysqli_query($linkbd, $sqlrInsert);

        }
        $out['insertaBien'] = true;
    }

    if($action == 'secpresu'){
        $Secpre = [];
        $sqlr = "SELECT id_seccion_presupuestal, nombre FROM ".\Modules\Presupuesto\Dependencias\CatalogoDependencias::UNA_POR_CODIGO." dep WHERE estado = 'S' ORDER BY id_seccion_presupuestal ASC";
        $res = mysqli_query($linkbd, $sqlr);
        while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
            array_push($Secpre, $row);
        }
        $out['Secpre'] = $Secpre;

    }


    header("Content-type: application/json");
    echo json_encode($out);
    die();