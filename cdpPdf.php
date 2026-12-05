<?php

use App\Budget\Cdp\CdpCertificate;
use App\Budget\Cdp\CdpCertificatePdf;
use App\Budget\Signatory;
use App\Pdf\Issuer;
use App\Storage\Branding;

	require_once('comun.inc');
	require_once "funciones.inc";
    require_once 'funcionesSP.inc.php';
	date_default_timezone_set("America/Bogota");
	if (session_status() === PHP_SESSION_NONE) {
		session_start();
	}

    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8");

    $codigoCdp = $_POST["idcomp"] ?? 0;
    $vigencia = $_POST["vigencia"] ?? '';
    $fechaCdp = $_POST["fecha"] ?? date('Y-m-d');
    
    $fechaCdp = date("d/m/Y", strtotime($fechaCdp));
    $date = DateTime::createFromFormat('d/m/Y', $fechaCdp);
    
    $fecha_formateada = $date ? $date->format('Y-m-d') : date('Y-m-d');
    $nombreArea = $_POST["solicita"] ?? '';
    $fechaVencimiento = new DateTime($fecha_formateada);

    $fecha = new DateTime($fecha_formateada);
    $fecha->modify('+120 days');
    $fechaVencimiento = $fecha->format('d/m/Y');

    $sql_relacion = "SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE consecutivo = $codigoCdp AND vigencia = '$vigencia'";
    $res_relacion = mysqli_query($linkbd, $sql_relacion);
    $row_relacion = $res_relacion ? mysqli_fetch_assoc($res_relacion) : null;
    $solicitudCdpId = (int)($row_relacion["id_solicitud_cdp"] ?? 0);

    $sql_det_vig = "SELECT id_vig_gasto FROM plan_solicitud_cdp_det WHERE id_solicitud_cdp = $solicitudCdpId LIMIT 1";
    $res_det_vig = mysqli_query($linkbd, $sql_det_vig);
    $row_det_vig = $res_det_vig ? mysqli_fetch_assoc($res_det_vig) : null;
    if (!$row_det_vig) {
        $sql_det_vig = "SELECT codigo_vigenciag FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$_POST[tipomov]' LIMIT 1";
        $res_det_vig = mysqli_query($linkbd, $sql_det_vig);
        $row_det_vig = $res_det_vig ? mysqli_fetch_assoc($res_det_vig) : null;
    }
    $idVigGasto = $row_det_vig['id_vig_gasto'] ?? $row_det_vig['codigo_vigenciag'] ?? 0;
    $sql_vig = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE id = '$idVigGasto'";
    $res_vig = mysqli_query($linkbd, $sql_vig);
    $row_vig = $res_vig ? mysqli_fetch_assoc($res_vig) : null;
    $tipoVigencia = $row_vig["nombre"] ?? '';

    $sql_solicitud_cdp = "SELECT id, consecutivo, id_paa, tipo_presupuesto, tipo_gasto, sector, tipo_contrato_o_acto, tipo_contrato, numero_acto, fecha_acto FROM plan_solicitud_cdp WHERE id = $solicitudCdpId";
    $res_solicitud_cdp = mysqli_query($linkbd, $sql_solicitud_cdp);
    $row_solicitud_cdp = $res_solicitud_cdp ? mysqli_fetch_assoc($res_solicitud_cdp) : null;
    $codigoSolicitud = $row_solicitud_cdp["consecutivo"] ?? '';
    $paaId = $row_solicitud_cdp["id_paa"] ?? 0;
    $tipoPresupuesto = $row_solicitud_cdp["tipo_presupuesto"] ?? 0;
    $tipoDocumento = $row_solicitud_cdp["tipo_contrato_o_acto"] ?? 0;

    $sql_sum_det = "SELECT SUM(valor) AS valor_total FROM plan_solicitud_cdp_det WHERE id_solicitud_cdp = $solicitudCdpId";
    $res_sum_det = mysqli_query($linkbd, $sql_sum_det);
    $row_sum_det = $res_sum_det ? mysqli_fetch_assoc($res_sum_det) : null;
    if (empty($row_sum_det['valor_total'])) {
        $sql_sum_det = "SELECT SUM(valor) AS valor_total FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$_POST[tipomov]'";
        $res_sum_det = mysqli_query($linkbd, $sql_sum_det);
        $row_sum_det = $res_sum_det ? mysqli_fetch_assoc($res_sum_det) : null;
    }

    $sql_vigencias_futuras = "SELECT id, num_acuerdo, objeto FROM ccpetcdp_vigencias_futuras WHERE vigencia = '$vigencia' AND consvigencia = $codigoCdp";
    $res_vigencias_futuras = mysqli_query($linkbd, $sql_vigencias_futuras);
    $row_vigencias_futuras = $res_vigencias_futuras ? mysqli_fetch_all($res_vigencias_futuras, MYSQLI_ASSOC) : [];

    $idAuxvigencias_futuras = $row_vigencias_futuras[0]['id'] ?? null;
    $vigenciasFuturasDet = [];
    if ($idAuxvigencias_futuras) {
        $sql_vigencias_fututas_det = "SELECT sector, fuente, proyecto, valor, vigencia FROM ccpetcdp_vigencias_futuras_det WHERE idccpetcdp_vigencia_futura = $idAuxvigencias_futuras";
        $res_vigencias_futuras_det = mysqli_query($linkbd, $sql_vigencias_fututas_det);
        $vigenciasFuturasDet = $res_vigencias_futuras_det ? mysqli_fetch_all($res_vigencias_futuras_det, MYSQLI_ASSOC) : [];
    }
    $valorVigenciasFuturas = 0;

    if(!empty($vigenciasFuturasDet)){
        foreach($vigenciasFuturasDet as $vigFut){
            $valorVigenciasFuturas += (float)($vigFut['valor'] ?? 0);
        }
    }

    $res_vf_cab = mysqli_query($linkbd, "SELECT * FROM plan_solicitud_cdp WHERE id = $solicitudCdpId");
    $vigenciasFuturas = ($res_vf_cab ? mysqli_fetch_assoc($res_vf_cab) : null) ?: [];
    $res_vf_det = mysqli_query($linkbd, "SELECT * FROM plan_solicitud_cdp_vigencias_futuras WHERE solicitud_id = $solicitudCdpId");
    $vigenciasFuturas["detalle"] = $res_vf_det ? mysqli_fetch_all($res_vf_det, MYSQLI_ASSOC) : [];
    
    $valorTotal = (float)($row_sum_det["valor_total"] ?? 0) + (float)($vigenciasFuturas["total_vigencia_futura"] ?? 0);
    $fun = $inv = $fun_inv = $nombreGasto = $contrato = $acta = $codSector = $nomSector = "";
    if ($tipoPresupuesto == 1) {
        $fun = "X";
        $sql_version = "SELECT MAX(version) AS version FROM cuentasccpet";
        $res_version = mysqli_query($linkbd, $sql_version);
        $row_version = $res_version ? mysqli_fetch_assoc($res_version) : null;
        $version = $row_version["version"] ?? 1;

        $tipoGasto = $row_solicitud_cdp["tipo_gasto"] ?? '';
        $sql_tipo_gasto = "SELECT nombre FROM cuentasccpet WHERE codigo = '$tipoGasto' AND nivel = 3 AND version = $version";
        $res_tipo_gasto = mysqli_query($linkbd, $sql_tipo_gasto);
        $row_tipo_gasto = $res_tipo_gasto ? mysqli_fetch_assoc($res_tipo_gasto) : null;
        $nombreGasto = mb_strtoupper($row_tipo_gasto["nombre"] ?? '');
    } else if ($tipoPresupuesto == 2) {
        $inv = "X";
        $codSector = $row_solicitud_cdp["sector"] ?? '';
        $sql_sector = "SELECT nombre FROM ccpetsectores WHERE codigo = '$codSector'";
        $res_sector = mysqli_query($linkbd, $sql_sector);
        $row_sector = $res_sector ? mysqli_fetch_assoc($res_sector) : null;
        $nomSector = mb_strtoupper($row_sector["nombre"] ?? '');
    } else {
        $fun_inv = "X";
    }

    if ($tipoDocumento == 1) {
        $contrato = "X";
    } else {
        $acta = "X";
    }

    //informacion general
    if ($paaId != 0) {
        $sql_plan_compras = "SELECT p.codplan AS codigo, m.nombre AS nombre_modalidad FROM contraplancompras AS p INNER JOIN plan_modalidad_seleccion AS m ON p.modalidad = m.codigo WHERE p.id = $paaId AND p.estado = 'S'";
        $res_plan_compras = mysqli_query($linkbd, $sql_plan_compras);
        $row_plan_compras = $res_plan_compras ? mysqli_fetch_assoc($res_plan_compras) : null;
        $paaCod = $row_plan_compras["codigo"] ?? "NO APLICA";
        $modalidad = isset($row_plan_compras["nombre_modalidad"]) ? mb_strtoupper(replaceChar($row_plan_compras["nombre_modalidad"])) : "NO APLICA";
    } else {
        $paaCod = "NO APLICA";
        $modalidad = "NO APLICA";
    }


    //imputacion presupuestal
    $sql_det = "SELECT s.cuenta, s.fuente AS codFuente, s.indicador AS codIndicador, b.codigo AS bpin, s.valor, s.meta FROM plan_solicitud_cdp_det AS s LEFT JOIN ccpproyectospresupuesto AS b ON s.id_bpin = b.id WHERE s.id_solicitud_cdp = $solicitudCdpId ORDER BY s.cuenta";
    $res_det = mysqli_query($linkbd, $sql_det);
    $row_det = $res_det ? mysqli_fetch_all($res_det, MYSQLI_ASSOC) : [];
    $data = $row_det;

    //version cuentas
    $sql_cargo = "SELECT id_cargo FROM pptofirmas WHERE id_comprobante='6' AND vigencia='$vigencia' ORDER BY id_cargo DESC";
    $res_cargo = mysqli_query($linkbd, $sql_cargo);
    $row_cargo = $res_cargo ? mysqli_fetch_assoc($res_cargo) : null;
    $idCargo = $row_cargo['id_cargo'] ?? 0;

    $sql_nom_cargo = "SELECT nombrecargo FROM planaccargos WHERE codpadre = 1 AND codcargo = '$idCargo'";
    $res_nom_cargo = mysqli_query($linkbd, $sql_nom_cargo);
    $row_nom_cargo = $res_nom_cargo ? mysqli_fetch_assoc($res_nom_cargo) : null;
    $cargo = $row_nom_cargo["nombrecargo"] ?? '';

    $sql_documento = "SELECT cedulanit FROM planestructura_terceros WHERE codcargo = '$idCargo' AND estado = 'S'";
    $res_documento = mysqli_query($linkbd, $sql_documento);
    $row_documento = $res_documento ? mysqli_fetch_assoc($res_documento) : null;
    $documento = !empty($row_documento["cedulanit"]) ? $row_documento["cedulanit"] : "";

    $sql_nombre = "SELECT CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2) AS nombre FROM terceros WHERE cedulanit = '$documento'";
    $res_nombre = mysqli_query($linkbd, $sql_nombre);
    $row_nombre = $res_nombre ? mysqli_fetch_assoc($res_nombre) : null;
    $nombre = preg_replace("/\s+/", " ", trim($row_nombre["nombre"] ?? ''));
    $nombre = mb_strtoupper($nombre);


    $sql_dependencia = "SELECT d.nombre AS nombre_dependencia FROM plan_solicitud_cdp_det AS s INNER JOIN pptoseccion_presupuestal AS d ON s.dependencia = d.id_seccion_presupuestal WHERE s.id_solicitud_cdp = '$solicitudCdpId' LIMIT 1";
    $res_dependencia = mysqli_query($linkbd, $sql_dependencia);
    $row_dependencia = $res_dependencia ? mysqli_fetch_assoc($res_dependencia) : null;
    $nomDependencia = $row_dependencia["nombre_dependencia"] ?? '';

    $sql_cuentas_fun = "SELECT cuenta, cpc, fuente, valor FROM plan_solicitud_cdp_det WHERE id_solicitud_cdp = $solicitudCdpId AND indicador = ''";
    $res_cuentas_fun = mysqli_query($linkbd, $sql_cuentas_fun);
    $row_cuentas_fun = $res_cuentas_fun ? mysqli_fetch_all($res_cuentas_fun, MYSQLI_ASSOC) : [];
    if(empty($row_cuentas_fun)) {
        $sql_cuentas_fun = "SELECT cuenta, productoservicio as cpc, fuente, valor FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$_POST[tipomov]' AND (indicador_producto = '' OR indicador_producto IS NULL)";
        $res_cuentas_fun = mysqli_query($linkbd, $sql_cuentas_fun);
        $row_cuentas_fun = $res_cuentas_fun ? mysqli_fetch_all($res_cuentas_fun, MYSQLI_ASSOC) : [];
    }
    $cuentasFun = $row_cuentas_fun;


    $sql_cuentas_inv = "SELECT s.indicador AS codIndicador, b.codigo AS bpin, s.fuente AS codFuente, s.cuenta, s.valor, s.meta FROM plan_solicitud_cdp_det AS s LEFT JOIN ccpproyectospresupuesto AS b ON s.id_bpin = b.id WHERE s.id_solicitud_cdp = $solicitudCdpId AND s.indicador != ''";
    $res_cuentas_inv = mysqli_query($linkbd, $sql_cuentas_inv);
    $row_cuentas_inv = $res_cuentas_inv ? mysqli_fetch_all($res_cuentas_inv, MYSQLI_ASSOC) : [];

    if(empty($row_cuentas_inv)) {
        $sql_cuentas_inv = "SELECT indicador_producto AS codIndicador, bpim AS bpin, fuente AS codFuente, cuenta, valor, meta FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$_POST[tipomov]' AND indicador_producto != ''";
        $res_cuentas_inv = mysqli_query($linkbd, $sql_cuentas_inv);
        $row_cuentas_inv = $res_cuentas_inv ? mysqli_fetch_all($res_cuentas_inv, MYSQLI_ASSOC) : [];
    }

    $cuentasInv = $row_cuentas_inv;



    if(count($data) == 0) {

        $sqlrCpdDet = "SELECT cuenta, fuente as codFuente, indicador_producto AS codIndicador, bpim AS bpin, valor, meta FROM ccpetcdp_detalle WHERE consvigencia = $codigoCdp AND vigencia = '$vigencia' AND tipo_mov = '$_POST[tipomov]'";
        $resCdepDet = mysqli_query($linkbd, $sqlrCpdDet);
        $rowCdepDet = $resCdepDet ? mysqli_fetch_all($resCdepDet, MYSQLI_ASSOC) : [];
        $data = $rowCdepDet;
    }

    $arrCodigoSectorial = [];
    $arrCodigoSectorialGasto = [];
    $sql = "SELECT co.codigo as codigo_sectorial, co.concepto as nombre_sectorial,
    ga.codigo as codigo_gasto, ga.concepto as nombre_gasto,
    det.id_detalle_sectorial as sectorial_detalle,det.id_sectorial_gasto as sectorial_gasto
    FROM plan_solicitud_cdp_det det
    LEFT JOIN ppto_codigos_sectoriales co ON det.id_detalle_sectorial = co.codigo
    LEFT JOIN cuipo_sec_prog_gastos ga ON det.id_sectorial_gasto = ga.codigo
    WHERE det.id_solicitud_cdp = '$solicitudCdpId'";
    if($codSector == 19){
        $resSectorial = mysqli_query($linkbd, $sql);
        $arrRequest = $resSectorial ? mysqli_fetch_all($resSectorial, MYSQLI_ASSOC) : [];
        $arrCodigoSectorial = array_values(array_filter($arrRequest,fn($e) => $e['sectorial_detalle'] != 0));
        $arrCodigoSectorialGasto = array_values(array_filter($arrRequest,fn($e) => $e['sectorial_gasto'] != 0));
    }else if($codSector == 22){
        $resSectorial = mysqli_query($linkbd, $sql);
        $arrCodigoSectorial = $resSectorial ? mysqli_fetch_all($resSectorial, MYSQLI_ASSOC) : [];
    }

    $valorCdp = (float) $valorTotal;

    $nombres = [];

    $sql_version_cuentas = "SELECT MAX(version) AS version FROM cuentasccpet";
    $res_version_cuentas = mysqli_query($linkbd, $sql_version_cuentas);
    $row_version_cuentas = $res_version_cuentas ? mysqli_fetch_assoc($res_version_cuentas) : null;
    $versionCuentas = $row_version_cuentas["version"] ?? 1;

    if (!function_exists('search_name_cuenta')) {
        function search_name_cuenta($version, $cuenta){
            $linkbd = conectar_v7();
            $linkbd -> set_charset("utf8");

            $partsCuenta = explode("-", $cuenta);
            $cuenta = $partsCuenta[0];

            $sql = "SELECT nombre FROM cuentasccpet WHERE codigo = '$cuenta' AND version = $version";
            $res = mysqli_query($linkbd, $sql);
            $row = $res ? mysqli_fetch_assoc($res) : null;

            if(!empty($partsCuenta[1])){
                $sqlAux = "SELECT nombre_auxiliar FROM cuentasccpet WHERE codigo = '$cuenta' AND codigo_auxiliar = '$partsCuenta[1]' AND version = $version";
                $resAux = mysqli_query($linkbd, $sqlAux);
                $rowAux = $resAux ? mysqli_fetch_assoc($resAux) : null;
                return ($row["nombre"] ?? '') . " " . ($rowAux["nombre_auxiliar"] ?? '');
            }

            return $row["nombre"] ?? '';
        }
    }

    if (!function_exists('search_name_cpc')) {
        function search_name_cpc($cpc){
            $linkbd = conectar_v7();
            $linkbd -> set_charset("utf8");
            $primerDigito = substr($cpc, 0, 1);
            if($primerDigito < 5){
                $sql = "SELECT titulo AS nombre FROM ccpetbienestransportables WHERE grupo LIKE '$cpc%' LIMIT 1";
            }else{
                $sql = "SELECT titulo AS nombre FROM ccpetservicios WHERE grupo LIKE '$cpc%' LIMIT 1";
            }

            $res = mysqli_query($linkbd, $sql);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            return $row["nombre"] ?? '';
            
        }
    }

    $isReversalMovement = ($_POST["tipomov"] ?? '') == "401" || ($_POST["tipomov"] ?? '') == "402";

    $operatingLines = [];
    foreach ($cuentasFun as $key => $fun) {
        $codTipoPresu = substr($fun["cuenta"], 0, 3);
        $nomTipoPresu = search_name_cuenta($versionCuentas, $codTipoPresu);
        $codTipoGasto = substr($fun["cuenta"], 0, 5);
        $nomTipoGasto = search_name_cuenta($versionCuentas, $codTipoGasto);
        $codDivisionGasto = substr($fun["cuenta"], 0, 8);
        $nameDivisionGasto = search_name_cuenta($versionCuentas, $codDivisionGasto);
        $codSubdivisionGasto = substr($fun["cuenta"], 0, 11);
        $nameSubdivisionGasto = search_name_cuenta($versionCuentas, $codSubdivisionGasto);
        $nameCuenta = search_name_cuenta($versionCuentas, $fun["cuenta"]);
        $sql_fuentes = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$fun[fuente]'";
        $res_fuentes = mysqli_query($linkbd, $sql_fuentes);
        $row_fuentes = $res_fuentes ? mysqli_fetch_assoc($res_fuentes) : null;
        $nomFuente = $row_fuentes["nombre"] ?? '';
        $nameCuentaCpc = !empty($fun["cpc"]) ? search_name_cpc($fun["cpc"]) : "";

        if ($codTipoPresu != '2.3') {
            $nombres[$fun["cuenta"]] = $nameCuenta;
            $nombres[$fun['fuente']] = $nomFuente;
        }

        $operatingLines[] = [
            'budgetType' => "$codTipoPresu - $nomTipoPresu",
            'expenseType' => "$codTipoGasto - $nomTipoGasto",
            'expenseDivision' => "$codDivisionGasto - $nameDivisionGasto",
            'expenseSubdivision' => "$codSubdivisionGasto - $nameSubdivisionGasto",
            'account' => "$fun[cuenta] - $nameCuenta",
            'cpc' => "$fun[cpc] - $nameCuentaCpc",
            'source' => "$fun[fuente] - $nomFuente",
            'value' => (float) ($isReversalMovement ? ($_POST["dvalor"][$key] ?? 0) : ($fun["valor"] ?? 0)),
        ];
    }

    $investmentLines = [];
    foreach ($cuentasInv as $key => $inv) {
        $codIndicador = $inv["codIndicador"] ?? '';
        $bpin = $inv["bpin"] ?? '';
        $codSectorInv = substr($codIndicador, 0, 2);
        $sql_sector = "SELECT nombre FROM ccpetsectores WHERE codigo = '$codSectorInv'";
        $res_sector = mysqli_query($linkbd, $sql_sector);
        $row_sector = $res_sector ? mysqli_fetch_assoc($res_sector) : null;
        $nomSectorInv = $row_sector["nombre"] ?? '';
        $codPrograma = substr($codIndicador, 0, 4);
        $sql_programa = "SELECT nombre, codigo_subprograma, nombre_subprograma FROM ccpetprogramas WHERE codigo LIKE '$codPrograma'";
        $res_programa = mysqli_query($linkbd, $sql_programa);
        $row_programa = $res_programa ? mysqli_fetch_assoc($res_programa) : null;
        $nomPrograma = $row_programa["nombre"] ?? '';
        $codSubPrograma = $codPrograma.($row_programa["codigo_subprograma"] ?? '');
        $nomSubPrograma = $row_programa["nombre_subprograma"] ?? '';
        $codProducto = substr($codIndicador, 0, 7);
        $sql_producto = "SELECT DISTINCT producto AS nombre FROM ccpetproductos WHERE cod_producto LIKE '$codProducto'";
        $res_producto = mysqli_query($linkbd, $sql_producto);
        $row_producto = $res_producto ? mysqli_fetch_assoc($res_producto) : null;
        $nomProducto = $row_producto["nombre"] ?? '';
        $sql_indicador = "SELECT indicador_producto AS nombre FROM ccpetproductos WHERE codigo_indicador LIKE '$codIndicador'";
        $res_indicador = mysqli_query($linkbd, $sql_indicador);
        $row_indicador = $res_indicador ? mysqli_fetch_assoc($res_indicador) : null;
        $nomIndicador = $row_indicador["nombre"] ?? '';
        $sql_bpin = "SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = '$bpin' AND vigencia = '$vigencia'";
        $res_bpin = mysqli_query($linkbd, $sql_bpin);
        $row_bpin = $res_bpin ? mysqli_fetch_assoc($res_bpin) : null;
        $nomBpin = $row_bpin["nombre"] ?? '';

        $sql_fuentes = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$inv[codFuente]'";
        $res_fuentes = mysqli_query($linkbd, $sql_fuentes);
        $row_fuentes = $res_fuentes ? mysqli_fetch_assoc($res_fuentes) : null;
        $nomFuente = $row_fuentes["nombre"] ?? '';

        $nombreMeta = "";
        if (!empty($inv['meta'])) {
            $sqlMeta = "
                SELECT 
                    det.nombre
                FROM 
                    plan_inscripcion_proyectos cab
                INNER JOIN 
                    plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
                INNER JOIN 
                    plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
                INNER JOIN 
                    plan_indicativo_det_metas det ON ind.id = det.plan_id
                WHERE 
                    cab.vigencia = $vigencia 
                    AND pro.bpin = '$bpin' 
                    AND det.indicador = '$codIndicador'
                    AND det.codigo = '$inv[meta]'";

            $resMeta = mysqli_query($linkbd, $sqlMeta);
            $requestMeta = $resMeta ? mysqli_fetch_assoc($resMeta) : null;
            $nombreMeta = $requestMeta['nombre'] ?? '';
        }

        $nameCuenta = search_name_cuenta($versionCuentas, $inv["cuenta"]);

        $nombres[$inv["cuenta"]] = $nameCuenta;
        $nombres[$bpin] = $nomBpin;
        $nombres[$inv['meta']] = $nombreMeta;
        $nombres[$inv['codFuente']] = $nomFuente;

        $investmentLines[] = [
            'sector' => "$codSectorInv - $nomSectorInv",
            'program' => "$codPrograma - $nomPrograma",
            'subprogram' => "$codSubPrograma - $nomSubPrograma",
            'product' => "$codProducto - $nomProducto",
            'indicator' => "$inv[codIndicador] - $nomIndicador",
            'bpin' => "$inv[bpin] - $nomBpin",
            'goal' => "$inv[meta] - $nombreMeta",
            'source' => "$inv[codFuente] - $nomFuente",
            'account' => (string) $inv["cuenta"],
            'value' => (float) ($isReversalMovement ? ($_POST["dvalor"][$key] ?? 0) : ($inv["valor"] ?? 0)),
        ];
    }

    $futureYears = null;
    if (($vigenciasFuturas["total_vigencia_futura"] ?? 0) > 0) {
        $futureYears = [
            'agreementNumber' => (string) ($vigenciasFuturas["numero_vigencia_futura"] ?? ''),
            'purpose' => (string) ($vigenciasFuturas["objeto_vigencia_futura"] ?? ''),
            'total' => (float) ($vigenciasFuturas["total"] ?? 0),
            'rows' => array_map(fn (array $det): array => [
                'year' => (string) ($det["vigencia"] ?? ''),
                'sector' => (string) ($det["sector"] ?? ''),
                'source' => (string) ($det["fuente"] ?? ''),
                'project' => (string) ($det["proyecto"] ?? ''),
                'value' => (float) ($det["valor"] ?? 0),
            ], $vigenciasFuturas["detalle"]),
        ];
    }

    $sqlr="SELECT formato_rubro FROM configbasica WHERE estado='S'";
    $resultr=mysqli_query($linkbd,$sqlr);
    $rowr=$resultr ? mysqli_fetch_assoc($resultr) : null;
    $formato_rubro=$rowr["formato_rubro"] ?? '';
    $rubroAcumulado = [];
    foreach ($data as $key => $d) {
        $rubroActual = [];
        $armadoNumero = '';
        $nombreRubro = '';
        if (empty($d["codIndicador"])) {
            $armadoNumero = "$d[cuenta]-$d[codFuente]";
            $nombreCcpet = $nombres[$d['cuenta']] ?? '';
            $nombreFuente = $nombres[$d['codFuente']] ?? '';
            $nombreRubro = "$nombreCcpet - $d[codFuente] $nombreFuente";
        } else  if ($d["codIndicador"] != ""){
            $codIndicador = $d["codIndicador"];
            if($formato_rubro == 2){
                $armadoNumero = "$codIndicador-$d[bpin]-$d[codFuente]-".substr($_POST['dsecPresupuestal'][$key] ?? '', 0, 2)."-".substr($_POST['dvigGasto'][$key] ?? '', 0, 1)."-".($_POST['dmedioPago'][$key] ?? '');
                $nombreRubro = $nombres[$d['bpin']] ?? '';
            }else{
                $sector = substr($codIndicador, 0, 2);
                $codPrograma = substr($codIndicador, 0, 4);
                $programa = substr($codIndicador, 2, 2);
                $sql_programa = "SELECT codigo_subprograma FROM ccpetprogramas WHERE codigo LIKE '$codPrograma'";
                $res_programa = mysqli_query($linkbd, $sql_programa);
                $row_programa = $res_programa ? mysqli_fetch_assoc($res_programa) : null;
                $subPrograma = $row_programa["codigo_subprograma"] ?? '';
                $producto = substr($codIndicador, 4, 3);
                $indicador = substr($codIndicador, 7, 2);

                $nombreBpin = $nombres[$d['bpin']] ?? '';
                $nombreMeta = $nombres[$d['meta']] ?? '';
                $nombreFuente = $nombres[$d['codFuente']] ?? '';

                $nombreRubro = "Proyecto: $nombreBpin - Meta: $nombreMeta - $d[codFuente] $nombreFuente";

                if ($d['meta'] == "") {
                    $armadoNumero = "$sector.$programa.$subPrograma.$producto.$indicador-$d[bpin]-$d[codFuente]";
                } else {
                    $armadoNumero = "$sector.$programa.$subPrograma.$producto.$indicador-$d[bpin]-$d[meta]-$d[codFuente]";
                }
            }


        }

        array_push($rubroActual, $armadoNumero);
        array_push($rubroActual, $nombreRubro);
        array_push($rubroActual, $d["valor"]);

        array_push($rubroAcumulado, $rubroActual);    

    }

    $resultado = [];

    foreach ($rubroAcumulado as $item) {
        $codigo      = $item[0];
        $descripcion = $item[1];
        $valor       = (float) $item[2];

        $resultado[$codigo] ??= [
            'descripcion' => $descripcion,
            'total'       => 0
        ];

        $resultado[$codigo]['total'] += $valor;
    }


    $items = [];
    $i = 0;
    foreach ($resultado as $codigo => $valor) {
        $items[] = [
            'code' => (string) $codigo,
            'description' => (string) $valor['descripcion'],
            'value' => (float) ($isReversalMovement ? ($_POST['dvalor'][$i] ?? 0) : $valor['total']),
        ];
        $i++;
    }

    $nombreTipoContrato = "";
    if ($tipoDocumento == 1) {
        $tipoContrato = $row_solicitud_cdp["tipo_contrato"] ?? 0;
        if ($tipoContrato == 1) {
            $nombreTipoContrato = "OBRA";
        } else if ($tipoContrato == 2){
            $nombreTipoContrato = "CONSULTORA DE SERVICIO";
        } else if ($tipoContrato == 3){
            $nombreTipoContrato = "SUMINISTRO Y/O COMPRAVENTA";
        } else if ($tipoContrato == 4){
            $nombreTipoContrato = "PRESTACIÓN DE SERVICIOS";
        } else {
            $nombreTipoContrato = "OTRO";
        }
    }

    $numeroActo = $row_solicitud_cdp["numero_acto"] ?? '';
    $fechaOriginal = $row_solicitud_cdp["fecha_acto"] ?? '';
    if ($fechaOriginal) {
        $partes = explode('-', $fechaOriginal);
        $fechaActo = ($partes[2] ?? '') . '/' . ($partes[1] ?? '') . '/' . ($partes[0] ?? '');
    } else {
        $fechaActo = '';
    }

    $usuario = $_POST["user"] ?? '';
    $sql_usuario = "SELECT nom_usu FROM usuarios WHERE usu_usu = '$usuario'";
    $res_usuario = mysqli_query($linkbd, $sql_usuario);
    $row_usuario = $res_usuario ? mysqli_fetch_assoc($res_usuario) : null;

    $certificate = new CdpCertificate(
        number: (string) $codigoCdp,
        date: $fechaCdp,
        expiryDate: $fechaVencimiento,
        fiscalYear: (string) $vigencia,
        amount: $valorCdp,
        certifier: new Signatory($nombre, $cargo),
        validityType: (string) $tipoVigencia,
        procurementPlan: (string) $paaCod,
        procurementMethod: (string) $modalidad,
        budgetType: (int) $tipoPresupuesto,
        expenseType: $nombreGasto,
        sectorCode: (string) $codSector,
        sectorName: $nomSector,
        isContract: $tipoDocumento == 1,
        contractType: $nombreTipoContrato,
        actNumber: (string) $numeroActo,
        actDate: $fechaActo,
        purpose: (string) ($_POST["objeto"] ?? ''),
        section: "ADMINISTRACIÓN CENTRAL",
        sectionComponent: (string) $nomDependencia,
        dependency: (string) $nombreArea,
        operatingLines: $operatingLines,
        investmentLines: $investmentLines,
        futureYears: $futureYears,
        items: $items,
        sectoralDetails: array_map(fn (array $d): array => ['code' => (string) $d['codigo_sectorial'], 'name' => (string) $d['nombre_sectorial']], $arrCodigoSectorial),
        sectoralExpenses: array_map(fn (array $d): array => ['code' => (string) $d['codigo_gasto'], 'name' => (string) $d['nombre_gasto']], $arrCodigoSectorialGasto),
        madeBy: (string) ($row_usuario["nom_usu"] ?? ''),
    );

    $watermarks = [];
    if (($_POST["tipomov"] ?? '') != "201") {
        $watermarks[] = "assets/img/reversado.png";
    }
    if (($_POST["estado"] ?? '') == "N") {
        $watermarks[] = "assets/img/anulado.png";
    }

    $pdf = new CdpCertificatePdf(
        Issuer::current($linkbd),
        $certificate,
        Branding::logoPath(),
        (string) ($_SESSION['nickusu'] ?? ''),
        (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        $watermarks,
    );
    $pdf->render()->Output('cdp.pdf', 'I');
