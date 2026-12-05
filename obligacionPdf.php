<?php

use App\Budget\Signatory;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Treasury\PaymentOrder\PaymentOrder;
use App\Treasury\PaymentOrder\PaymentOrderPdf;

	require_once('comun.inc');
	require_once "funciones.inc";
    require_once 'funcionesSP.inc.php';
	date_default_timezone_set("America/Bogota");
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8");

    $nombreGasto = $codSector = $nomSector = $nombreTipoContrato = $numeroActo = $fechaActo = "";
    $tipoComprobante = 11;
    $numeroContrato = $_POST["contrato"] ?? '';
    $consecutivo = $_POST["idcomp"] ?? '';
    $vigencia = $_POST["vigencia"] ?? '';
    $codRp = $_POST["rp"] ?? '';
    $docBeneficiario = $_POST["tercero"] ?? '';

    $arrNombreDescuentos = $_POST["dndescuentos"] ?? [];
    $arrCantidadDescuentos = $_POST["ddescuentos"] ?? [];
    $arrBaseDescuentos = $_POST["dbase"] ?? [];
    $arrPorcentajesDescuentos = $_POST["dporcentajes"] ?? [];
    $arrValoresDescuentos = $_POST["ddesvalores"] ?? [];

    $sql_rp_cab = "SELECT idcdp AS cdp FROM ccpetrp WHERE consvigencia = '$codRp' AND vigencia = '$vigencia'";
    $row_rp_cab = ($legacyQueryResult = mysqli_query($linkbd, $sql_rp_cab)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
    $codCdp = $row_rp_cab["cdp"] ?? '';

    $sql_relacion_solicitud = "SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE consecutivo = '$codCdp' AND vigencia = '$vigencia'";
    $row_relacion_solicitud = ($legacyQueryResult = mysqli_query($linkbd, $sql_relacion_solicitud)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $sql_solicitud_cdp = "SELECT consecutivo, id_paa, tipo_presupuesto, tipo_gasto, sector, tipo_contrato_o_acto, tipo_contrato, numero_acto, fecha_acto FROM plan_solicitud_cdp WHERE id = ".($row_relacion_solicitud["id_solicitud_cdp"] ?? '');
    $row_solicitud_cdp = ($legacyQueryResult = mysqli_query($linkbd, $sql_solicitud_cdp)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $paaId = $row_solicitud_cdp["id_paa"] ?? '';
    $tipoPresupuesto = $row_solicitud_cdp["tipo_presupuesto"] ?? 0;
    $tipoDocumento = $row_solicitud_cdp["tipo_contrato_o_acto"] ?? 0;

    $sql_plan_compras = "SELECT p.codplan AS codigo, m.nombre AS nombre_modalidad FROM contraplancompras AS p INNER JOIN plan_modalidad_seleccion AS m ON p.modalidad = m.codigo WHERE p.id = $paaId AND p.estado = 'S'";
    $row_plan_compras = ($legacyQueryResult = mysqli_query($linkbd, $sql_plan_compras)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $paaCod = $row_plan_compras["codigo"] ?? '';
    $modalidad = strtoupper((string) ($row_plan_compras["nombre_modalidad"] ?? ''));

    $sql_cuentas_fun = "SELECT cuentap AS cuenta, productoservicio AS cpc, fuente, valor FROM tesoordenpago_det WHERE id_orden = $consecutivo AND bpim = ''";
    $cuentasFun = ($legacyQueryResult = mysqli_query($linkbd, $sql_cuentas_fun)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

    $sql_cuentas_inv = "SELECT indicador_producto AS codIndicador, bpim AS bpin, fuente AS codFuente, cuentap AS cuenta, valor, meta FROM tesoordenpago_det WHERE id_orden = $consecutivo AND bpim != ''";
    $cuentasInv = ($legacyQueryResult = mysqli_query($linkbd, $sql_cuentas_inv)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

    $sql_det = "SELECT cuentap AS cuenta, fuente AS codFuente, indicador_producto AS codIndicador, bpim AS bpin, meta, valor FROM tesoordenpago_det WHERE id_orden = $consecutivo";
    $data = ($legacyQueryResult = mysqli_query($linkbd, $sql_det)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
    $nombres = [];

    $sql_version = "SELECT MAX(version) AS version FROM cuentasccpet";
    $row_version = ($legacyQueryResult = mysqli_query($linkbd, $sql_version)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
    $versionCuentas = $row_version["version"] ?? '';

    if ($tipoPresupuesto == 1) {
        $tipoGasto = $row_solicitud_cdp["tipo_gasto"];
        $sql_tipo_gasto = "SELECT nombre FROM cuentasccpet WHERE codigo = '$tipoGasto' AND nivel = 3 AND version = $versionCuentas";
        $row_tipo_gasto = ($legacyQueryResult = mysqli_query($linkbd, $sql_tipo_gasto)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $nombreGasto = strtoupper((string) ($row_tipo_gasto["nombre"] ?? ''));
    } else if ($tipoPresupuesto == 2) {
        $codSector = $row_solicitud_cdp["sector"];
        $sql_sector = "SELECT nombre FROM ccpetsectores WHERE codigo = '$codSector'";
        $row_sector = ($legacyQueryResult = mysqli_query($linkbd, $sql_sector)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $nomSector = strtoupper((string) ($row_sector["nombre"] ?? ''));
    }

    if ($tipoDocumento == 1) {
        $tipoContrato = $row_solicitud_cdp["tipo_contrato"];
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
    } else {
        $numeroActo = $row_solicitud_cdp["numero_acto"] ?? '';
        $fechaOriginal = $row_solicitud_cdp["fecha_acto"] ?? '';
        if ($fechaOriginal) {
            $partes = explode('-', $fechaOriginal);
            $fechaActo = ($partes[2] ?? '') . '/' . ($partes[1] ?? '') . '/' . $partes[0];
        }
    }

    $sql_comprobantes = "SELECT cuenta, detalle,
    SUM(valdebito) AS valdebito,
    SUM(valcredito) AS valcredito
    FROM comprobante_det
    WHERE tipo_comp = '$tipoComprobante'
    AND numerotipo = '$consecutivo'
    AND cuenta
    IN (
        SELECT cuenta_deb
        FROM tesoordenpago_cuenta
        WHERE id_orden = $consecutivo
        UNION SELECT cuenta_cred
        FROM tesoordenpago_cuenta
        WHERE id_orden = $consecutivo
        UNION
        SELECT '1906040001'
    )
    GROUP BY cuenta, detalle
    ORDER BY id_det ASC";
    $row_comprobantes = ($legacyQueryResult = mysqli_query($linkbd, $sql_comprobantes)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

    $accountingEntries = [];
    foreach ($row_comprobantes as $comprobante) {
        $sql_cuenta = "SELECT nombre FROM cuentasnicsp WHERE cuenta = '$comprobante[cuenta]'";
        $row_cuenta = ($legacyQueryResult = mysqli_query($linkbd, $sql_cuenta)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $accountingEntries[] = [
            'account' => (string) $comprobante['cuenta'],
            'name' => ($row_cuenta["nombre"] ?? '') != "" ? (string) $row_cuenta["nombre"] : "Cuenta no creada",
            'detail' => (string) $comprobante['detalle'],
            ...PaymentOrder::entrySide((float) $comprobante["valdebito"], (float) $comprobante["valcredito"]),
        ];
    }

    function search_name_cuenta($version, $cuenta){
        $linkbd = conectar_v7();
        $linkbd -> set_charset("utf8");

        $partsCuenta = explode("-", $cuenta);
        $cuenta = $partsCuenta[0];

        $sql = "SELECT nombre FROM cuentasccpet WHERE codigo = '$cuenta' AND version = $version";
        $row = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

        if (($partsCuenta[1] ?? '') != '') {
            $sqlAux = "SELECT nombre_auxiliar FROM cuentasccpet WHERE codigo = '$cuenta' AND codigo_auxiliar = '$partsCuenta[1]' AND version = $version";
            $row_aux = ($legacyQueryResult = mysqli_query($linkbd, $sqlAux)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            return ($row["nombre"] ?? '')." - ".($row_aux["nombre_auxiliar"] ?? '');
        }

        return $row["nombre"] ?? '';
    }

    $operatingLines = [];
    foreach ($cuentasFun as $fun) {
        $codTipoPresu = substr($fun["cuenta"], 0, 3);
        $codTipoGasto = substr($fun["cuenta"], 0, 5);
        $codDivisionGasto = substr($fun["cuenta"], 0, 8);
        $codSubdivisionGasto = substr($fun["cuenta"], 0, 11);
        $nameCuenta = search_name_cuenta($versionCuentas, $fun["cuenta"]);
        $sql_fuentes = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$fun[fuente]'";
        $row_fuentes = ($legacyQueryResult = mysqli_query($linkbd, $sql_fuentes)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $nomFuente = $row_fuentes["nombre"] ?? '';

        $nombres[$fun["cuenta"]] = $nameCuenta;
        $nombres[$fun['fuente']] = $nomFuente;

        $operatingLines[] = [
            'budgetType' => "$codTipoPresu - ".search_name_cuenta($versionCuentas, $codTipoPresu),
            'expenseType' => "$codTipoGasto - ".search_name_cuenta($versionCuentas, $codTipoGasto),
            'expenseDivision' => "$codDivisionGasto - ".search_name_cuenta($versionCuentas, $codDivisionGasto),
            'expenseSubdivision' => "$codSubdivisionGasto - ".search_name_cuenta($versionCuentas, $codSubdivisionGasto),
            'account' => "$fun[cuenta] - $nameCuenta",
            'cpc' => (string) $fun["cpc"],
            'source' => "$fun[fuente] - $nomFuente",
            'value' => (float) ($fun["valor"] ?? 0),
        ];
    }

    $investmentLines = [];
    foreach ($cuentasInv as $inv) {
        $codIndicador = (string) $inv["codIndicador"];
        $bpin = (string) $inv["bpin"];
        $codSectorInv = substr($codIndicador, 0, 2);
        $sql_sector = "SELECT nombre FROM ccpetsectores WHERE codigo = '$codSectorInv'";
        $row_sector = ($legacyQueryResult = mysqli_query($linkbd, $sql_sector)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $nomSectorInv = $row_sector["nombre"] ?? '';
        $codPrograma = substr($codIndicador, 0, 4);
        $sql_programa = "SELECT nombre, codigo_subprograma, nombre_subprograma FROM ccpetprogramas WHERE codigo LIKE '$codPrograma'";
        $row_programa = ($legacyQueryResult = mysqli_query($linkbd, $sql_programa)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $codProducto = substr($codIndicador, 0, 7);
        $sql_producto = "SELECT DISTINCT producto AS nombre FROM ccpetproductos WHERE cod_producto LIKE '$codProducto'";
        $row_producto = ($legacyQueryResult = mysqli_query($linkbd, $sql_producto)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $sql_indicador = "SELECT indicador_producto AS nombre FROM ccpetproductos WHERE codigo_indicador LIKE '$codIndicador'";
        $row_indicador = ($legacyQueryResult = mysqli_query($linkbd, $sql_indicador)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $sql_bpin = "SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = '$bpin' AND vigencia = '$vigencia'";
        $row_bpin = ($legacyQueryResult = mysqli_query($linkbd, $sql_bpin)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $nomBpin = $row_bpin["nombre"] ?? '';
        $sql_fuentes = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$inv[codFuente]'";
        $row_fuentes = ($legacyQueryResult = mysqli_query($linkbd, $sql_fuentes)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $nomFuente = $row_fuentes["nombre"] ?? '';

        $nombreMeta = '';
        if ($inv['meta'] != "") {
            $sqlMeta = "SELECT det.nombre FROM plan_inscripcion_proyectos cab
                INNER JOIN plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
                INNER JOIN plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
                INNER JOIN plan_indicativo_det_metas det ON ind.id = det.plan_id
                WHERE cab.vigencia = $vigencia AND pro.bpin = '$inv[bpin]' AND det.indicador = '$inv[codIndicador]' AND det.codigo = '$inv[meta]'";
            $requestMeta = ($legacyQueryResult = mysqli_query($linkbd, $sqlMeta)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nombreMeta = $requestMeta['nombre'] ?? '';
        }

        $nombres[$bpin] = $nomBpin;
        $nombres[$inv['meta']] = $nombreMeta;
        $nombres[$inv['codFuente']] = $nomFuente;

        $investmentLines[] = [
            'sector' => "$codSectorInv - $nomSectorInv",
            'program' => "$codPrograma - ".($row_programa["nombre"] ?? ''),
            'subprogram' => $codPrograma.($row_programa["codigo_subprograma"] ?? '')." - ".($row_programa["nombre_subprograma"] ?? ''),
            'product' => "$codProducto - ".($row_producto["nombre"] ?? ''),
            'indicator' => "$inv[codIndicador] - ".($row_indicador["nombre"] ?? ''),
            'bpin' => "$inv[bpin] - $nomBpin",
            'goal' => "$inv[meta] - $nombreMeta",
            'source' => "$inv[codFuente] - $nomFuente",
            'account' => (string) $inv["cuenta"],
            'value' => (float) ($inv["valor"] ?? 0),
        ];
    }

    $sqlr="SELECT formato_rubro FROM configbasica WHERE estado='S'";
    $resultr=mysqli_query($linkbd,$sqlr);
    $rowr=$resultr instanceof \mysqli_result ? mysqli_fetch_assoc($resultr) : null;
    $formato_rubro=$rowr["formato_rubro"] ?? '';

    $items = [];
    foreach ($data as $key => $d) {
        $armadoNumero = $nombreRubro = '';
        if ($d["codIndicador"] == "") {
            $armadoNumero = "$d[cuenta]-$d[codFuente]";
            $nombreRubro = ($nombres[$d['cuenta']] ?? '')." - $d[codFuente] ".($nombres[$d['codFuente']] ?? '');
        } else {
            $codIndicador = $d["codIndicador"];
            if ($formato_rubro == 2) {
                $armadoNumero = "$codIndicador-$d[bpin]-$d[codFuente]-".substr($_POST['dseccion'][$key] ?? '', 0, 2)."-".substr($_POST['dvigasto'][$key] ?? '', 0, 1)."-".($_POST['dmediopago'][$key] ?? '');
                $nombreRubro = $nombres[$d['bpin']] ?? '';
            } else {
                $codPrograma = substr($codIndicador, 0, 4);
                $sql_programa = "SELECT codigo_subprograma FROM ccpetprogramas WHERE codigo LIKE '$codPrograma'";
                $row_programa = ($legacyQueryResult = mysqli_query($linkbd, $sql_programa)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
                $programa = substr($codIndicador, 0, 2).".".substr($codIndicador, 2, 2).".".($row_programa["codigo_subprograma"] ?? '').".".substr($codIndicador, 4, 3).".".substr($codIndicador, 7, 2);

                $nombreRubro = "Proyecto: ".($nombres[$d['bpin']] ?? '')." - Meta: ".($nombres[$d['meta']] ?? '')." - $d[codFuente] ".($nombres[$d['codFuente']] ?? '');
                $armadoNumero = $d['meta'] == "" ? "$programa-$d[bpin]-$d[codFuente]" : "$programa-$d[bpin]-$d[meta]-$d[codFuente]";
            }
        }

        $items[$armadoNumero] ??= ['code' => (string) $armadoNumero, 'description' => (string) $nombreRubro, 'value' => 0.0];
        $items[$armadoNumero]['value'] += (float) $d["valor"];
    }

    $withholdings = [];
    foreach ((array) $arrNombreDescuentos as $i => $nombreDescuento) {
        $withholdings[] = [
            'name' => ($arrCantidadDescuentos[$i] ?? '')." - $nombreDescuento",
            'base' => (float) ($arrBaseDescuentos[$i] ?? 0),
            'percentage' => (string) ($arrPorcentajesDescuentos[$i] ?? ''),
            'value' => (float) ($arrValoresDescuentos[$i] ?? 0),
        ];
    }

    $sqlrcc = "SELECT nom_usu FROM usuarios WHERE usu_usu = '".($_POST['user'] ?? '')."'";
    $rowcc = ($legacyQueryResult = mysqli_query($linkbd, $sqlrcc)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $signatories = [];
    $sql_firmas = "SELECT id_cargo FROM pptofirmas WHERE id_comprobante = '8' AND vigencia = '$vigencia'";
    $row_firmas = ($legacyQueryResult = mysqli_query($linkbd, $sql_firmas)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
    foreach ($row_firmas as $firma) {
        if ($firma["id_cargo"] == 0) {
            $signatories[] = new Signatory((string) buscatercero($docBeneficiario), "Beneficiario");
        } else {
            $sql_funcionario = "SELECT cedulanit, (SELECT nombrecargo FROM planaccargos WHERE codcargo = '$firma[id_cargo]') AS cargo FROM planestructura_terceros WHERE codcargo = '$firma[id_cargo]' AND estado = 'S'";
            $row_funcionario = ($legacyQueryResult = mysqli_query($linkbd, $sql_funcionario)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $cargo = (string) ($row_funcionario["cargo"] ?? '');
            $signatories[] = new Signatory(
                (string) buscar_empleado($row_funcionario["cedulanit"] ?? ''),
                $cargo,
                str_contains(strtolower($cargo), 'alcalde') ? Branding::signaturePath('firma_alcalde.png') : null,
            );
        }
    }

    $order = new PaymentOrder(
        number: (string) $consecutivo,
        date: (string) ($_POST["fecha"] ?? ''),
        fiscalYear: (string) $vigencia,
        budgetRegistration: (string) $codRp,
        amount: (float) ($_POST["valor"] ?? 0),
        amountToPay: (float) ($_POST["valorcheque"] ?? 0),
        withholdingsAmount: (float) ($_POST["valorretencion"] ?? 0),
        withholdingBase: (float) ($_POST["base"] ?? 0),
        vat: (float) ($_POST["iva"] ?? 0),
        procurementPlan: (string) $paaCod,
        procurementMethod: $modalidad,
        budgetType: (int) $tipoPresupuesto,
        expenseType: $nombreGasto,
        sectorCode: (string) $codSector,
        sectorName: $nomSector,
        isContract: $tipoDocumento == 1,
        contractNumber: (string) $numeroContrato,
        contractType: $nombreTipoContrato,
        actNumber: (string) $numeroActo,
        actDate: $fechaActo,
        beneficiaryName: (string) ($_POST["ntercero"] ?? ''),
        beneficiaryDocument: (string) $docBeneficiario,
        detail: (string) ($_POST["detallegreso"] ?? ''),
        withholdings: $withholdings,
        operatingLines: $operatingLines,
        investmentLines: $investmentLines,
        items: array_values($items),
        accountingEntries: $accountingEntries,
        signatories: $signatories,
        madeBy: (string) ($rowcc["nom_usu"] ?? ''),
        status: (string) ($_POST["estado"] ?? ''),
    );

    $pdf = new PaymentOrderPdf(
        Issuer::current($linkbd),
        $order,
        Branding::logoPath(),
        (string) ($_SESSION['nickusu'] ?? ''),
        (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        ['N' => 'assets/img/anulado.png', 'R' => 'assets/img/reversado.png'],
    );
    $pdf->render()->Output('obligacion.pdf', 'I');
