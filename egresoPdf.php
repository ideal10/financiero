<?php

use App\Budget\Signatory;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Treasury\Disbursement\Disbursement;
use App\Treasury\Disbursement\DisbursementPdf;

	require_once('comun.inc');
	require_once "funciones.inc";
    require_once 'funcionesSP.inc.php';
	date_default_timezone_set("America/Bogota");
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8");
    $nombreGasto = $nomSector = $codSector = $nombreTipoContrato = $numeroActo = $fechaActo = "";
    $numeroContrato = $_POST["contrato"] ?? '';
    $consecutivo = $_POST["egreso"] ?? '';
    $vigencia = $_POST["vigencia"] ?? '';
    $fecha = $_POST["fecha"] ?? '';
    $codObligacion = $_POST["orden"] ?? 0;
    $detalle = $_POST["concepto"] ?? '';
    $valorTotal = $_POST["valororden"] ?? 0;
    $valorAPagar = $_POST["valorpagar"] ?? 0;
    $valorRetencion = $_POST["retenciones"] ?? 0;
    $docBeneficiario = $_POST["tercero"] ?? '';
    $nomBeneficiario = $_POST["ntercero"] ?? '';
    $cuentaBancaria = (string) ($_POST["tercerocta"] ?? '');
    $cuentaBancariaEntidad = ($_POST["nbanco"] ?? '')." - ".($_POST["tcta"] ?? '')." - ".($_POST["cb"] ?? '');
    $tipoPago = strtoupper((string) ($_POST["tipop"] ?? ''));
    $formaPago = $tipoPago == 'CHEQUE' ? 'CHEQUE: ' . ($_POST["ncheque"] ?? '') : $tipoPago;
    $estado = $_POST["estado"] ?? '';
    $tipoComprobante = 6;

    $arrNombreDescuentos = $_POST["dndescuentos"] ?? [];
    $arrCantidadDescuentos = $_POST["ddescuentos"] ?? [];
    $arrPorcentajesDescuentos = $_POST["dporcentajes"] ?? [];
    $arrValoresDescuentos = $_POST["ddesvalores"] ?? [];

    $sqlr_obl = "SELECT id_rp FROM tesoordenpago WHERE id_orden = '$codObligacion'";
    $res_obl = mysqli_query($linkbd, $sqlr_obl);
    $row_obl = $res_obl instanceof \mysqli_result ? mysqli_fetch_row($res_obl) : null;

    $sql_rp_cab = "SELECT idcdp AS cdp FROM ccpetrp WHERE consvigencia = '".($row_obl[0] ?? '')."' AND vigencia = '$vigencia'";
    $row_rp_cab = ($legacyQueryResult = mysqli_query($linkbd, $sql_rp_cab)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
    $codCdp = $row_rp_cab["cdp"] ?? '';

    $sql_relacion_solicitud = "SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE consecutivo = '$codCdp' AND vigencia = '$vigencia'";
    $row_relacion_solicitud = ($legacyQueryResult = mysqli_query($linkbd, $sql_relacion_solicitud)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $sql_solicitud_cdp = "SELECT consecutivo, id_paa, tipo_presupuesto, tipo_gasto, sector, tipo_contrato_o_acto, tipo_contrato, numero_acto, fecha_acto FROM plan_solicitud_cdp WHERE id = '".($row_relacion_solicitud["id_solicitud_cdp"] ?? 0)."'";
    $row_solicitud_cdp = ($legacyQueryResult = mysqli_query($linkbd, $sql_solicitud_cdp)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $paaId = $row_solicitud_cdp["id_paa"] ?? 0;
    $tipoPresupuesto = $row_solicitud_cdp["tipo_presupuesto"] ?? 0;
    $tipoDocumento = $row_solicitud_cdp["tipo_contrato_o_acto"] ?? 0;

    $sql_plan_compras = "SELECT p.codplan AS codigo, m.nombre AS nombre_modalidad FROM contraplancompras AS p INNER JOIN plan_modalidad_seleccion AS m ON p.modalidad = m.codigo WHERE p.id = '$paaId' AND p.estado = 'S'";
    $row_plan_compras = ($legacyQueryResult = mysqli_query($linkbd, $sql_plan_compras)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $paaCod = $row_plan_compras["codigo"] ?? '';
    $modalidad = mb_strtoupper((string) ($row_plan_compras["nombre_modalidad"] ?? ''));

    $sql_version = "SELECT MAX(version) AS version FROM cuentasccpet";
    $row_version = ($legacyQueryResult = mysqli_query($linkbd, $sql_version)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
    $version = $row_version["version"] ?? 0;

    if ($tipoPresupuesto == 1) {
        $tipoGasto = $row_solicitud_cdp["tipo_gasto"];
        $sql_tipo_gasto = "SELECT nombre FROM cuentasccpet WHERE codigo = '$tipoGasto' AND nivel = 3 AND version = $version";
        $row_tipo_gasto = ($legacyQueryResult = mysqli_query($linkbd, $sql_tipo_gasto)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $nombreGasto = mb_strtoupper((string) ($row_tipo_gasto["nombre"] ?? ''));
    } else if ($tipoPresupuesto == 2) {
        $codSector = $row_solicitud_cdp["sector"];
        $sql_sector = "SELECT nombre FROM ccpetsectores WHERE codigo = '$codSector'";
        $row_sector = ($legacyQueryResult = mysqli_query($linkbd, $sql_sector)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $nomSector = mb_strtoupper((string) ($row_sector["nombre"] ?? ''));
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
            $fechaActo = ($partes[2] ?? '') . '/' . ($partes[1] ?? '') . '/' . ($partes[0] ?? '');
        }
    }

    $sql_comprobantes = "SELECT cuenta, detalle, SUM(valdebito) AS valdebito, SUM(valcredito) AS valcredito FROM comprobante_det WHERE tipo_comp = '$tipoComprobante' AND numerotipo = '$consecutivo' GROUP BY cuenta ORDER BY cuenta ASC";
    $row_comprobantes = ($legacyQueryResult = mysqli_query($linkbd, $sql_comprobantes)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

    $accountingEntries = [];
    foreach ($row_comprobantes as $comprobante) {
        $sql_cuenta = "SELECT nombre FROM cuentasnicsp WHERE cuenta = '$comprobante[cuenta]'";
        $row_cuenta = ($legacyQueryResult = mysqli_query($linkbd, $sql_cuenta)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $accountingEntries[] = [
            'account' => (string) $comprobante['cuenta'],
            'name' => ($row_cuenta["nombre"] ?? '') != "" ? (string) $row_cuenta["nombre"] : "Cuenta no creada",
            'detail' => (string) $comprobante['detalle'],
            ...Disbursement::netEntry((float) $comprobante["valdebito"], (float) $comprobante["valcredito"]),
        ];
    }

    $sql_multicuentas = "SELECT tercero, cuentabanco, banco, valor FROM tesoegresos_multicuentas WHERE id_egreso = '$consecutivo'";
    $row_multicuentas = ($legacyQueryResult = mysqli_query($linkbd, $sql_multicuentas)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

    $thirdPartyAccounts = array_map(fn (array $multiCuenta): array => [
        'document' => (string) $multiCuenta['tercero'],
        'name' => (string) buscatercero($multiCuenta['tercero']),
        'account' => (string) $multiCuenta['cuentabanco'],
        'accountName' => (string) buscacuenta($multiCuenta['banco']),
        'value' => (float) $multiCuenta['valor'],
    ], $row_multicuentas);

    $sql_det = "SELECT cuentap AS cuenta, fuente AS codFuente, indicador_producto AS codIndicador, bpim AS bpin, meta, valor, seccion_presupuestal, codigo_vigenciag, medio_pago FROM tesoordenpago_det WHERE id_orden = '$codObligacion'";
    $data = ($legacyQueryResult = mysqli_query($linkbd, $sql_det)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
    $nombres = [];

    foreach ($data as $d) {
        $codTipoPresu = substr($d["cuenta"], 0, 3);

        if ($codTipoPresu == '2.3') {
            $sql_fuentes = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$d[codFuente]'";
            $row_fuentes = ($legacyQueryResult = mysqli_query($linkbd, $sql_fuentes)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nomFuente = $row_fuentes["nombre"] ?? '';

            $sql_bpin = "SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = '$d[bpin]' AND vigencia = '$vigencia'";
            $row_bpin = ($legacyQueryResult = mysqli_query($linkbd, $sql_bpin)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nomBpin = $row_bpin["nombre"] ?? '';

            $nombreMeta = '';
            if ($d['meta'] != "") {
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
                        cab.vigencia = '$vigencia'
                        AND pro.bpin = '$d[bpin]'
                        AND det.indicador = '$d[codIndicador]'
                        AND det.codigo = '$d[meta]'";

                $requestMeta = ($legacyQueryResult = mysqli_query($linkbd, $sqlMeta)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
                $nombreMeta = $requestMeta['nombre'] ?? '';
            }

            $nombres[$d['bpin']] = $nomBpin;
            $nombres[$d['meta']] = $nombreMeta;
            $nombres[$d['codFuente']] = $nomFuente;
        } else {
            $partsCuenta = explode("-", $d["cuenta"]);
            $cuentaSearch = $partsCuenta[0];

            $sql = "SELECT nombre FROM cuentasccpet WHERE codigo = '$cuentaSearch' AND version = $version";
            $row = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nameCuenta = $row['nombre'] ?? '';

            if (($partsCuenta[1] ?? '') != '') {
                $sqlAux = "SELECT nombre_auxiliar FROM cuentasccpet WHERE codigo = '$cuentaSearch' AND codigo_auxiliar = '$partsCuenta[1]' AND version = $version";
                $row_aux = ($legacyQueryResult = mysqli_query($linkbd, $sqlAux)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
                $nameCuenta = ($row["nombre"] ?? '')." - ".($row_aux["nombre_auxiliar"] ?? '');
            }

            $sql_fuentes = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$d[codFuente]'";
            $row_fuentes = ($legacyQueryResult = mysqli_query($linkbd, $sql_fuentes)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $nomFuente = $row_fuentes["nombre"] ?? '';

            $nombres[$d['cuenta']] = $nameCuenta;
            $nombres[$d['codFuente']] = $nomFuente;
        }
    }

    $sqlr="SELECT formato_rubro FROM configbasica WHERE estado='S'";
    $resultr=mysqli_query($linkbd,$sqlr);
    $rowr=$resultr instanceof \mysqli_result ? mysqli_fetch_assoc($resultr) : null;
    $formato_rubro=$rowr["formato_rubro"] ?? '';

    $items = [];
    foreach ($data as $d) {
        if ($d["codIndicador"] == "") {
            $armadoNumero = "$d[cuenta]-$d[codFuente]";
            $nombreRubro = ($nombres[$d['cuenta']] ?? '')." - $d[codFuente] ".($nombres[$d['codFuente']] ?? '');
        } else {
            $codIndicador = $d["codIndicador"];
            if ($formato_rubro == 2) {
                $armadoNumero = "$codIndicador-$d[bpin]-$d[codFuente]-$d[seccion_presupuestal]-$d[codigo_vigenciag]-$d[medio_pago]";
                $nombreRubro = $nombres[$d['bpin']] ?? '';
            } else {
                $sector = substr($codIndicador, 0, 2);
                $codPrograma = substr($codIndicador, 0, 4);
                $programa = substr($codIndicador, 2, 2);
                $sql_programa = "SELECT codigo_subprograma FROM ccpetprogramas WHERE codigo LIKE '$codPrograma'";
                $row_programa = ($legacyQueryResult = mysqli_query($linkbd, $sql_programa)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
                $subPrograma = $row_programa["codigo_subprograma"] ?? '';
                $producto = substr($codIndicador, 4, 3);
                $indicador = substr($codIndicador, 7, 2);

                $nombreRubro = "Proyecto: ".($nombres[$d['bpin']] ?? '')." - Meta: ".($nombres[$d['meta']] ?? '')." - $d[codFuente] ".($nombres[$d['codFuente']] ?? '');

                if ($d['meta'] == "") {
                    $armadoNumero = "$sector.$programa.$subPrograma.$producto.$indicador-$d[bpin]-$d[codFuente]";
                } else {
                    $armadoNumero = "$sector.$programa.$subPrograma.$producto.$indicador-$d[bpin]-$d[meta]-$d[codFuente]";
                }
            }
        }

        $items[] = ['code' => (string) $armadoNumero, 'description' => (string) $nombreRubro, 'value' => (float) $d["valor"]];
    }

    $withholdings = [];
    foreach ((array) $arrNombreDescuentos as $i => $nombreDescuento) {
        $withholdings[] = [
            'name' => (string) $nombreDescuento,
            'code' => (string) ($arrCantidadDescuentos[$i] ?? ''),
            'percentage' => (string) ($arrPorcentajesDescuentos[$i] ?? ''),
            'value' => (float) ($arrValoresDescuentos[$i] ?? 0),
        ];
    }

    $usuario = $_POST["user"] ?? '';
    $sql_usuario = "SELECT nom_usu FROM usuarios WHERE usu_usu = '$usuario'";
    $row_usuario = ($legacyQueryResult = mysqli_query($linkbd, $sql_usuario)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
    $nombreUsuario = (string) ($row_usuario["nom_usu"] ?? '');

    $signatories = [];
    $sql_firmas = "SELECT id_cargo FROM pptofirmas WHERE id_comprobante = '11' AND vigencia = '$vigencia'";
    $row_firmas = ($legacyQueryResult = mysqli_query($linkbd, $sql_firmas)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
    $firmaAlcalde = Branding::signaturePath('firma_alcalde.png');

    foreach ($row_firmas as $firma) {
        if ($firma["id_cargo"] == 0) {
            $signatories[] = new Signatory((string) buscatercero($docBeneficiario), "Beneficiario");
        } else if ($firma["id_cargo"] == 40) {
            $signatories[] = new Signatory($nombreUsuario, "Profesional");
        } else {
            $sql_funcionario = "SELECT cedulanit, (SELECT nombrecargo FROM planaccargos WHERE codcargo = '$firma[id_cargo]') AS cargo FROM planestructura_terceros WHERE codcargo = '$firma[id_cargo]' AND estado = 'S'";
            $row_funcionario = ($legacyQueryResult = mysqli_query($linkbd, $sql_funcionario)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $cargo = (string) ($row_funcionario["cargo"] ?? '');
            $signatories[] = new Signatory(
                (string) buscar_empleado($row_funcionario["cedulanit"] ?? ''),
                $cargo,
                str_contains(mb_strtolower($cargo), 'alcalde') ? $firmaAlcalde : null,
            );
        }
    }

    $disbursement = new Disbursement(
        number: (string) $consecutivo,
        date: (string) $fecha,
        fiscalYear: (string) $vigencia,
        paymentOrder: (string) $codObligacion,
        orderAmount: (float) $valorTotal,
        withholdingsAmount: (float) $valorRetencion,
        amountToPay: (float) $valorAPagar,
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
        entityBankAccount: $cuentaBancariaEntidad,
        paymentMethod: $formaPago,
        beneficiaryName: (string) $nomBeneficiario,
        beneficiaryDocument: (string) $docBeneficiario,
        beneficiaryBankAccount: $cuentaBancaria,
        detail: (string) $detalle,
        withholdings: $withholdings,
        items: $items,
        accountingEntries: $accountingEntries,
        thirdPartyAccounts: $thirdPartyAccounts,
        signatories: $signatories,
        madeBy: $nombreUsuario,
        isActive: $estado == "ACTIVO",
    );

    $pdf = new DisbursementPdf(
        Issuer::current($linkbd),
        $disbursement,
        Branding::logoPath(),
        (string) ($_SESSION['nickusu'] ?? ''),
        (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        "assets/img/reversado.png",
    );
    $pdf->render()->Output('egreso.pdf', 'I');
