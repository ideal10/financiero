<?php
require_once BASE_URL.'/Librerias/core/Helpers.php';

/**
    * Retorna todas las dependencias que encuentre en estado 'S' activo
    * @return array retorna array con id, codigo dependencia y nombre
*/
function getAllDependencias() {
    $con = getConexion();
    $sql = "
        SELECT
            id,
            id_seccion_presupuestal AS codigo,
            nombre
        FROM
            pptoseccion_presupuestal
        WHERE
            estado = 'S'
        ORDER BY
            id ASC
    ";
    $row = $con->select_all($sql);
    return $row;
}

function getAllSeccionesPresupuestales() {
    $con = getConexion();

    $sql = "
        SELECT
            id,
            id_cc,
            nombre
        FROM
            pptouniejecu
        WHERE
            estado = 'S'
        ORDER BY
            id ASC
    ";
    $row = $con->select_all($sql);
    return $row;
}

function getVigenciasDeGasto() {
    $con = getConexion();
    $sql = "
        SELECT
            codigo,
            nombre
        FROM
            ccpet_vigenciadelgasto
        ORDER BY
            id ASC

    ";
    $row = $con->select_all($sql);
    return $row;
}

function getVigencias($bloqueado) {
    $con = getConexion();
    $sql = "
        SELECT
            anio AS vigencia
        FROM
            admbloqueoanio
        WHERE
            bloqueado = '$bloqueado'
        ORDER BY 
            anio ASC
    ";
    $row = $con->select_all($sql);
    return $row;
}

function ultimaVersionCatalogoIngresos() {
    $con = getConexion();
    $sql = "
        SELECT 
            MAX(version) AS ultima_version
        FROM 
            cuentasingresosccpet
    ";
    return $con->select($sql)['ultima_version'];
}

function ultimaVersionCatalogoGastos() {
    $con = getConexion();
    $sql = "
        SELECT 
            MAX(version) AS ultima_version
        FROM 
            cuentasccpet
    ";
    return $con->select($sql)['ultima_version'];
}

function getCuentasAuxiliaresSeleccionadas(string $catalogo, string $codigoDependencia){
    $con = getConexion();
    if ($catalogo == 'Ingresos') {
        $sql = "
            SELECT
                codigo,
                nombre,
                tipo,
                nivel
            FROM
                cuentasingresosccpetseleccionadas
            WHERE
                dependencia = '$codigoDependencia'
            ORDER BY
                codigo ASC
        ";
        $row = $con->select_all($sql);
    } else if ($catalogo == 'Gastos') {
        $sql = "
            SELECT
                codigo,
                nombre,
                tipo,
                nivel
            FROM
                cuentasgastosccpetseleccionadas
            WHERE
                dependencia = '$codigoDependencia'
            ORDER BY
                codigo ASC
        ";
        $row = $con->select_all($sql);
    }

    return $row;
}

function getCuentasMayores(string $catalogo) {
    $con = getConexion();
    
    if ($catalogo == 'Ingresos') {
        $versionCatalogoIngresos = ultimaVersionCatalogoIngresos();
        $sql = "
            SELECT
                codigo,
                nombre,
                tipo,
                nivel
            FROM
                cuentasingresosccpet
            WHERE
                version = $versionCatalogoIngresos
                AND tipo = 'A'
        ";
        $row = $con->select_all($sql);
    } else if ($catalogo == 'Gastos') {
        $versionCatalogoGastos = ultimaVersionCatalogoGastos();
        $sql = "
            SELECT
                codigo,
                nombre,
                tipo,
                nivel
            FROM
                cuentasccpet
            WHERE
                version = $versionCatalogoGastos
                AND tipo = 'A'
        ";
        $row = $con->select_all($sql);
    }

    return $row;
}

function getAllFuentesPresupuestales() {
    $con = getConexion();

    $sql = "
        SELECT
            codigo_fuente AS codigo,
            nombre
        FROM
            ccpet_fuentes_cuipo
        ORDER BY
            codigo_fuente ASC
    ";
    $row = $con->select_all($sql);
    return $row;
}

function getParametrosCuipoByTipo($tipo) {
    $con = getConexion();

    $sql = "
        SELECT
            codigo,
            nombre
        FROM
            ccpparametroscuipo
        WHERE
            tipo = $tipo
            AND estado = 'S'
        ORDER BY
            CAST(codigo AS UNSIGNED) ASC
    ";
    $row = $con->select_all($sql);
    return $row;
}

function getDetalleSectorial(string $sector = "") {
    $con = getConexion();
    $sql = "SELECT codigo, concepto as nombre FROM ppto_codigos_sectoriales WHERE sector = '$sector' || codigo = '0'";
    $row = $con->select_all($sql);
    return $row;
}

function getSectorialGastos(bool $salud) {
    $con = getConexion();
    $filtro = "";
    if ($salud == "0") {
        $filtro = "WHERE codigo = '0' ";
    }
    $sql = "
        SELECT
            codigo,
            concepto AS nombre
        FROM
            cuipo_sec_prog_gastos 
        $filtro
        ORDER BY
            CAST(codigo AS UNSIGNED) ASC
    ";
    $row = $con->select_all($sql);
    return $row;
}

function getAllPoliticasPublicas() {
    $con = getConexion();

    $sql = "
        SELECT
            codigo,
            nombre
        FROM
            ccpet_politicapublica
        ORDER BY
            codigo ASC
    ";
    $row = $con->select_all($sql);
    return $row;
}

function getPaginacionTercerosCuin(string $campoBusqueda, int $limitePagina, int $paginaActual) {
    $con = getConexion();
    $limit = $inicio = $filtroBusqueda = "";

    if (!empty($campoBusqueda)) $filtroBusqueda = " WHERE CONCAT_WS(' ', nit, nombre) LIKE '%$campoBusqueda%'";

    $inicio = ($paginaActual - 1) * $limitePagina;

    if (!empty($limitePagina)) {
        $limit = "LIMIT $inicio, $limitePagina";
    }

    $sql = "
        SELECT
            id_entidad,
            nit,
            nombre
        FROM
            ccpet_cuin
        $filtroBusqueda
        ORDER BY
            id ASC
        $limit
    ";
    $row = $con->select_all($sql);

    $sqlTotal = "
        SELECT
            COUNT(*) AS total
        FROM
            ccpet_cuin
        $filtroBusqueda
    ";
    $totalRegistros = $con->select($sqlTotal)["total"];
    $totalPages = intval($totalRegistros > 0 && (float) $limitePagina != 0 ? ceil($totalRegistros/$limitePagina) : 0);
    $totalPages = $totalPages == 0 ? 1 : $totalPages;

    return ["data"=>$row,"total"=>$totalPages];
}

function getPttoEstadoRubro($parametros) {
    /* Parametros para esta función sera los siguientes:
    cuenta => cuentas ccpet
    fuente => fuente presupuestal
    tipo_presupuesto => 1.Funcionamiento, 2.Servicio a la deuda, 3.Inversión
    dependencia => antigua sección presupuestal,
    medio_pago => medio de pago CSF o SSF
    vig_gasto => vigencia del gasto
    bpin => bpin o codigo de proyecto
    indicador => indicador que se obtiene de sector, programa y producto
    vigencia => año de consulta
    area => area, nuevo parametro.
    meta => codigo de meta
    */

    $con = getConexion();
    $inicial = 0;
    $adicion = 0;
    $reduccion = 0;
    $credito = 0;
    $contracredito = 0;
    $saldoCdp = 0;
    $saldoFinal = 0;

    $parametros["area"] = toogleArea() == "S" ? $parametros["area"] : '';
    $parametros["cpc"] = toogleArea() == "S" ? $parametros["cpc"] : '%';

    $bpinId = search_id_bpin($parametros["bpin"], $parametros["vigencia"]); /* se busca el id para realizar busqueda en tabla de solicitud de cdp */

    $critAreaInv = $parametros["area"] == "" ? "" : " AND TB2.area LIKE '%$parametros[area]%'";
    $critAreaFun = $parametros["area"] == "" ? "" : " AND area LIKE '%$parametros[area]%'";

    $critCpc = $parametros["cpc"] == "" ? "" : " AND producto_servicio LIKE '$parametros[cpc]%'";
    $critCpc_cdp = $parametros["cpc"] == "" ? "" : " AND productoservicio LIKE '$parametros[cpc]%'";
    $critCpc_sol_cdp = $parametros["cpc"] == "" ? "" : " AND det.cpc LIKE '$parametros[cpc]%'";
    $critCpc_ad = $parametros["cpc"] == "" ? "" : " AND clasificador LIKE '$parametros[cpc]%'";

    /* saldo inicial */
    if ($parametros["tipo_presupuesto"] == 3) {
        $sql_proyectos = "SELECT *
        FROM ccpproyectospresupuesto AS TB1, ccpproyectospresupuesto_presupuesto AS TB2 
        WHERE TB1.codigo LIKE '$parametros[bpin]%' 
        AND TB2.id_fuente LIKE '$parametros[fuente]%' 
        AND TB2.indicador_producto LIKE '$parametros[indicador]%' 
        AND TB1.id = TB2.codproyecto 
        AND TB1.vigencia LIKE '$parametros[vigencia]%' 
        AND TB2.vigencia_gasto LIKE '$parametros[vig_gasto]%' 
        AND TB1.idunidadej LIKE '$parametros[dependencia]%'
        AND TB2.metas LIKE '$parametros[meta]%' ";
        $data_proyectos = $con->select($sql_proyectos);

        if(empty($data_proyectos)){
            $parametros['meta'] ="";
            $sql_proyectos = "SELECT SUM(TB2.valorcsf) AS valorCSF, SUM(TB2.valorssf) AS valorSSF 
            FROM ccpproyectospresupuesto AS TB1, ccpproyectospresupuesto_presupuesto AS TB2 
            WHERE TB1.codigo LIKE '$parametros[bpin]%' 
            AND TB2.id_fuente LIKE '$parametros[fuente]%' 
            AND TB2.indicador_producto LIKE '$parametros[indicador]%' 
            AND TB1.id = TB2.codproyecto 
            AND TB1.vigencia LIKE '$parametros[vigencia]%' 
            AND TB2.vigencia_gasto LIKE '$parametros[vig_gasto]%' 
            AND TB1.idunidadej LIKE '$parametros[dependencia]%'
            AND TB2.metas LIKE '$parametros[meta]%' ";
        }else{
            $sql_proyectos = "SELECT COALESCE(SUM(TB2.valorcsf),0) AS valorCSF, COALESCE(SUM(TB2.valorssf),0) AS valorSSF 
            FROM ccpproyectospresupuesto AS TB1, ccpproyectospresupuesto_presupuesto AS TB2 
            WHERE TB1.codigo LIKE '$parametros[bpin]%' 
            AND TB2.id_fuente LIKE '$parametros[fuente]%' 
            AND TB2.indicador_producto LIKE '$parametros[indicador]%' 
            AND TB1.id = TB2.codproyecto 
            AND TB1.vigencia LIKE '$parametros[vigencia]%' 
            AND TB2.vigencia_gasto LIKE '$parametros[vig_gasto]%' 
            AND TB1.idunidadej LIKE '$parametros[dependencia]%'
            AND TB2.metas LIKE '$parametros[meta]%' ";
        }
        
        $data_proyectos = $con->select($sql_proyectos);
        
        
        if ($parametros['medio_pago'] == 'CSF') {
            $inicial += $data_proyectos["valorCSF"];
        } else {
            $inicial += $data_proyectos["valorSSF"];
        }

        /* saldo del cdp de inversion */
        $sql_cdp = "SELECT SUM(valor) AS valor_total_cdp 
        FROM ccpetcdp_detalle 
        WHERE bpim LIKE '$parametros[bpin]%' 
        AND fuente LIKE '$parametros[fuente]%' 
        AND indicador_producto LIKE '$parametros[indicador]%' 
        AND vigencia LIKE '$parametros[vigencia]%' 
        AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
        AND medio_pago LIKE '$parametros[medio_pago]%' 
        AND tipo_mov = '201' 
        AND seccion_presupuestal LIKE '$parametros[dependencia]%'
        AND meta LIKE '$parametros[meta]%'";

        $sql_cdp_rev = "SELECT SUM(valor) AS valor_total_cdp_rev 
        FROM ccpetcdp_detalle 
        WHERE bpim LIKE '$parametros[bpin]%' 
        AND fuente LIKE '$parametros[fuente]%' 
        AND indicador_producto LIKE '$parametros[indicador]%' 
        AND vigencia LIKE '$parametros[vigencia]%' 
        AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
        AND medio_pago LIKE '$parametros[medio_pago]%' 
        AND tipo_mov LIKE '4%' 
        AND seccion_presupuestal LIKE '$parametros[dependencia]%'
        AND meta LIKE '$parametros[meta]%'";

        $data_cdp = $con->select($sql_cdp);
        $data_cdp_rev = $con->select($sql_cdp_rev);
        $saldoCdp = $data_cdp["valor_total_cdp"] - $data_cdp_rev["valor_total_cdp_rev"];

        $cuentaValida = '';
    }
    else {
        $sql_inicial = "SELECT SUM(valor) AS valor_total_inicial 
        FROM ccpetinicialgastosfun 
        WHERE cuenta = '$parametros[cuenta]' 
        AND fuente = '$parametros[fuente]' 
        AND vigencia = '$parametros[vigencia]' 
        AND seccion_presupuestal = '$parametros[dependencia]' 
        AND medio_pago = '$parametros[medio_pago]' 
        AND vigencia_gasto = '$parametros[vig_gasto]' $critCpc";
        $data_inicial = $con->select($sql_inicial);

        $inicial += $data_inicial["valor_total_inicial"];

        $sql_cdp = "SELECT SUM(valor) AS valor_total_cdp 
        FROM ccpetcdp_detalle 
        WHERE cuenta = '$parametros[cuenta]' 
        AND fuente = '$parametros[fuente]' 
        AND vigencia = '$parametros[vigencia]' 
        AND seccion_presupuestal = '$parametros[dependencia]' 
        AND medio_pago = '$parametros[medio_pago]' 
        AND codigo_vigenciag = '$parametros[vig_gasto]' 
        AND tipo_mov = '201' $critCpc_cdp";

        $sql_cdp_rev = "SELECT SUM(valor) AS valor_total_cdp_rev 
        FROM ccpetcdp_detalle 
        WHERE cuenta = '$parametros[cuenta]' 
        AND fuente = '$parametros[fuente]' 
        AND vigencia = '$parametros[vigencia]' 
        AND seccion_presupuestal = '$parametros[dependencia]' 
        AND medio_pago = '$parametros[medio_pago]' 
        AND codigo_vigenciag = '$parametros[vig_gasto]' $critCpc_cdp 
        AND tipo_mov LIKE '4%'";

        $sql_solicitud_cdp = "SELECT SUM(valor) AS valor_total_solicitud 
        FROM plan_solicitud_cdp_det AS det 
        INNER JOIN plan_solicitud_cdp AS cab ON det.id_solicitud_cdp = cab.id 
        WHERE det.cuenta = '$parametros[cuenta]' 
        AND det.fuente = '$parametros[fuente]' 
        AND cab.vigencia = '$parametros[vigencia]' 
        AND det.dependencia = '$parametros[dependencia]' 
        AND det.medio_pago = '$parametros[medio_pago]' 
        AND det.id_vig_gasto = '$parametros[vig_gasto]' 
        AND cab.id_area_solicitante = '$parametros[area]' $critCpc_sol_cdp 
        AND cab.estado = 'S'";

        $data_cdp = $con->select($sql_cdp);
        $data_cdp_rev = $con->select($sql_cdp_rev);
        $data_solicitud_cdp = $con->select($sql_solicitud_cdp);
        $saldoCdp = ($data_cdp["valor_total_cdp"] - $data_cdp_rev["valor_total_cdp_rev"]) + $data_solicitud_cdp["valor_total_solicitud"];

        $cuentaValida = $parametros['cuenta'];
    }
    
    /* adición a presupuesto */
    $sql_adicion = "SELECT SUM(valor) AS valot_total_adicion 
    FROM ccpet_adiciones 
    WHERE cuenta LIKE '$cuentaValida%' 
    AND fuente LIKE '$parametros[fuente]%' 
    AND vigencia LIKE '$parametros[vigencia]%' 
    AND seccion_presupuestal LIKE '$parametros[dependencia]%' 
    AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
    AND medio_pago LIKE '$parametros[medio_pago]%' 
    AND programatico LIKE '$parametros[indicador]%' 
    AND bpim LIKE '$parametros[bpin]%' 
    AND meta LIKE '$parametros[meta]%' $critCpc_ad";

    $data_adicion = $con->select($sql_adicion);
    $adicion = $data_adicion["valot_total_adicion"];

    /* reduccion a presupuesto */
    $sql_reduccion = "SELECT SUM(valor) AS valor_total_reduccion 
    FROM ccpet_reducciones 
    WHERE cuenta LIKE '$cuentaValida%' 
    AND fuente LIKE '$parametros[fuente]%' 
    AND vigencia LIKE '$parametros[vigencia]%' 
    AND seccion_presupuestal LIKE '$parametros[dependencia]%' 
    AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
    AND medio_pago LIKE '$parametros[medio_pago]%' 
    AND programatico LIKE '$parametros[indicador]%' 
    AND bpim LIKE '$parametros[bpin]%' 
    AND meta LIKE '$parametros[meta]%' 
    $critCpc";

    $data_reduccion = $con->select($sql_reduccion);
    $reduccion = $data_reduccion["valor_total_reduccion"];

    /* traslado credito */
    $sql_credito = "SELECT SUM(valor) AS valor_total_credito 
    FROM ccpet_traslados 
    WHERE cuenta LIKE '$cuentaValida%' 
    AND fuente LIKE '$parametros[fuente]%' 
    AND vigencia LIKE '$parametros[vigencia]%' 
    AND seccion_presupuestal LIKE '$parametros[dependencia]%' 
    AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
    AND medio_pago LIKE '$parametros[medio_pago]%' 
    AND programatico LIKE '$parametros[indicador]%' 
    AND bpim LIKE '$parametros[bpin]%' 
    AND tipo = 'C' AND meta LIKE '$parametros[meta]%' 
    $critCpc";

    $data_credito = $con->select($sql_credito);
    $credito = $data_credito["valor_total_credito"];

    /* traslado contracredito */
    $sql_contracredito = "SELECT SUM(valor) AS valor_total_contracredito 
    FROM ccpet_traslados 
    WHERE cuenta LIKE '$cuentaValida%' 
    AND fuente LIKE '$parametros[fuente]%' 
    AND vigencia LIKE '$parametros[vigencia]%' 
    AND seccion_presupuestal LIKE '$parametros[dependencia]%' 
    AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
    AND medio_pago LIKE '$parametros[medio_pago]%' 
    AND programatico LIKE '$parametros[indicador]%' 
    AND bpim LIKE '$parametros[bpin]%' 
    AND tipo = 'R' 
    AND meta LIKE '$parametros[meta]%' $critCpc ";
    
    $data_contracredito = $con->select($sql_contracredito);
    $contracredito = $data_contracredito["valor_total_contracredito"];


    $inicial = round($inicial, 2);
    $adicion = round($adicion, 2);
    $reduccion = round($reduccion, 2);
    $credito = round($credito, 2);
    $contracredito = round($contracredito, 2);
    $definitivo = $inicial +  ($adicion - $reduccion) + ($credito - $contracredito);
    $saldoCdp = round($saldoCdp, 2);

    /* Calculo del saldo final sumando y restando la progrmacion presupuestal menos saldo del cdp. */
    $saldoFinal = $definitivo - $saldoCdp;
    $saldoFinal = round($saldoFinal, 2);
    
    $arrData = [
        "inicial"=>$inicial,
        "adicion"=>$adicion,
        "reduccion"=>$reduccion,
        "credito"=>$credito,
        "contracredito"=>$contracredito,
        "definitivo"=>$definitivo,
        "disponibilidad"=>$saldoCdp,
        "saldo"=>$saldoFinal,
    ];
    return $arrData;
}

function getPttoCuentasIngresos(){
    $version = getVersionIngresosCcpet();
    $con = getConexion();
    $sql = "SELECT 
    codigo,
    nombre, 
    padre,
    nivel,
    tipo 
    FROM cuentasingresosccpet 
    WHERE version = $version AND tipo = 'A'";
    $request = $con->select_all($sql);
    $arrCuentas = [];
    foreach ($request as $mayor) {
        array_push($arrCuentas,$mayor);
        $sql = "SELECT 
        CASE 
            WHEN codigo_auxiliar IS NULL OR codigo_auxiliar = '' 
            THEN codigo 
            ELSE CONCAT(codigo,'-',codigo_auxiliar)
        END AS codigo,
        CASE 
            WHEN codigo_auxiliar IS NULL OR codigo_auxiliar = '' 
            THEN nombre 
            ELSE CONCAT(nombre,' - ',nombre_auxiliar)
        END AS nombre,
        padre,
        nivel,
        tipo 
        FROM cuentasingresosccpet 
        WHERE version = $version AND tipo = 'C' AND padre = '$mayor[codigo]'";
        $capturas = $con->select_all($sql);
        foreach ($capturas as $captura) {array_push($arrCuentas,$captura);}
    }
    return $arrCuentas;
}

function getPttoCuentasGastosCcpet(){
    $version = getVersionGastosCcpet();
    $con = getConexion();
    $sql = "SELECT 
    codigo,
    nombre,
    nivel,
    tipo 
    FROM cuentasccpet 
    WHERE version = $version AND tipo = 'A'";
    $request = $con->select_all($sql);
    $arrCuentas = [];
    foreach ($request as $mayor) {
        array_push($arrCuentas,$mayor);
        $sql = "SELECT 
        CASE 
            WHEN codigo_auxiliar IS NULL OR codigo_auxiliar = '' 
            THEN codigo 
            ELSE CONCAT(codigo,'-',codigo_auxiliar)
        END AS codigo,
        CASE 
            WHEN codigo_auxiliar IS NULL OR codigo_auxiliar = '' 
            THEN nombre 
            ELSE CONCAT(nombre,' - ',nombre_auxiliar)
        END AS nombre,
        nivel,
        tipo 
        FROM cuentasccpet 
        WHERE version = $version AND tipo = 'C' AND padre = '$mayor[codigo]'";
        $capturas = $con->select_all($sql);
        foreach ($capturas as $captura) {array_push($arrCuentas,$captura);}
    }
    return $arrCuentas;
}

function getPttoParametroRubro($tipo){
    try {
        $con = getConexion();
        $sql = "SELECT * FROM ccpet_parametros_rubro WHERE tipo = '$tipo'";
        $request = $con->select($sql);
        if(empty($request)){ $request = []; }
    } catch (\Throwable) {
        $request = [];
    }
    return $request;
}

/**
 * Dependencias para las exportaciones del presupuesto inicial.
 *
 * TEMPORAL: igual que getAllDependencias(), no exige que la dependencia esté configurada en la
 * vigencia consultada. Devuelve cada código una sola vez, prefiriendo la configuración de esa
 * vigencia y, si no existe, la más reciente. Los valores siempre se filtran por vigencia aparte.
 */
function getDependenciasExportacion(string $vigencia) {
    $con = getConexion();
    $sql = "
        SELECT
            id_seccion_presupuestal AS codigo,
            nombre,
            id_unidad_ejecutora AS unidad
        FROM
            pptoseccion_presupuestal
        ORDER BY
            (vigencia = ?) DESC,
            (estado = 'S') DESC,
            vigencia DESC,
            id DESC
    ";
    $dependencias = [];
    foreach ($con->select_all($sql, [$vigencia]) as $dependencia) {
        $codigo = $dependencia['codigo'];
        if (!isset($dependencias[$codigo])) {
            $dependencias[$codigo] = $dependencia;
        }
    }
    return $dependencias;
}

/**
 * Arma la estructura sección > dependencia > cuentas de los reportes de ingresos y gastos iniciales.
 *
 * Las cuentas salen de los registros presupuestales y no del catálogo de cuentas seleccionadas:
 * así no se omiten las que faltan en él ni se suman dos veces las que están repetidas.
 *
 * @param array  $arrDetalle registros de la vigencia (dependencia, cuenta, fuente, medio_pago, vigencia_gasto, valor)
 * @param string $catalogo   'Ingresos' o 'Gastos'
 */
function armarExportacionPresupuestoInicial(array $arrDetalle, string $catalogo, string $vigencia) {
    if (empty($arrDetalle)) {
        return [];
    }

    $arrDependencias = getDependenciasExportacion($vigencia);
    $arrMayores = array_column(getCuentasMayores($catalogo), null, 'codigo');
    $objRubro = new Rubros();

    $detallePorDependencia = [];
    foreach ($arrDetalle as $detalle) {
        $detallePorDependencia[$detalle['dependencia']][] = $detalle;
    }
    ksort($detallePorDependencia, SORT_NUMERIC);

    $arrData = [];

    foreach ($detallePorDependencia as $codigoDependencia => $detalles) {
        $codigoDependencia = (string)$codigoDependencia;
        $dependencia = $arrDependencias[$codigoDependencia] ?? ['nombre' => 'DEPENDENCIA SIN CONFIGURAR', 'unidad' => ''];
        $mayores = [];
        $auxiliares = [];
        $totalDependencia = 0;

        foreach ($detalles as $detalle) {
            $valor = (float)$detalle['valor'];
            $totalDependencia += $valor;

            // Acumula el valor en cada cuenta mayor de la jerarquía (2, 2.1, 2.1.3, ...)
            $partes = explode('.', $detalle['cuenta']);
            array_pop($partes);
            while (!empty($partes)) {
                $codigoMayor = implode('.', $partes);
                if (isset($arrMayores[$codigoMayor])) {
                    if (!isset($mayores[$codigoMayor])) {
                        $mayores[$codigoMayor] = [
                            'codigo' => $codigoMayor,
                            'nombre' => $arrMayores[$codigoMayor]['nombre'],
                            'tipo' => 'A',
                            'valor' => 0
                        ];
                    }
                    $mayores[$codigoMayor]['valor'] += $valor;
                }
                array_pop($partes);
            }

            $rubro = $objRubro->getRubro([
                'cuenta' => $detalle['cuenta'],
                'fuente' => $detalle['fuente'],
                'dependencia' => $codigoDependencia,
                'codigo_vigencia' => $detalle['vigencia_gasto'],
                'vigencia_gasto' => $detalle['vigencia_gasto'],
                'medio_pago' => $detalle['medio_pago'],
                'bpim' => '',
                'indicador' => '',
                'meta' => ''
            ]);

            $auxiliares[$detalle['cuenta']][] = [
                'codigo' => $detalle['cuenta'],
                'nombre' => $rubro['cuenta']['nombre'] ?? '',
                'tipo' => 'C',
                'rubro' => $rubro['codigo'] ?? '',
                'nombre_rubro' => $rubro['nombre'] ?? '',
                'fuente' => $detalle['fuente'],
                'nombre_fuente' => $rubro['fuente']['nombre'] ?? '',
                'vigencia_gasto' => $detalle['vigencia_gasto'],
                'valor' => $detalle['valor']
            ];
        }

        $codigos = array_unique(array_map('strval', array_merge(array_keys($mayores), array_keys($auxiliares))));
        sort($codigos, SORT_STRING);

        $arrCuentas = [];
        foreach ($codigos as $codigo) {
            // round() evita que residuos de decimales muestren cuentas mayores en cero
            if (isset($mayores[$codigo]) && round($mayores[$codigo]['valor'], 2) != 0) {
                $arrCuentas[] = $mayores[$codigo];
            }
            foreach ($auxiliares[$codigo] ?? [] as $cuenta) {
                $arrCuentas[] = $cuenta;
            }
        }

        $codigoUnidad = $dependencia['unidad'];
        if (!isset($arrData[$codigoUnidad])) {
            $arrData[$codigoUnidad] = [
                'codigo' => $codigoUnidad,
                'nombre' => $dependencia['nombre'],
                'dependencias' => [],
                'total' => 0
            ];
        }
        $arrData[$codigoUnidad]['dependencias'][] = [
            'codigo' => $codigoDependencia,
            'nombre' => $dependencia['nombre'],
            'cuentas' => $arrCuentas,
            'total' => $totalDependencia
        ];
        $arrData[$codigoUnidad]['total'] += $totalDependencia;
    }

    return array_values($arrData);
}

/* Texto del encabezado con las vigencias del gasto incluidas en la exportación de ingresos o gastos iniciales */
function getTextoVigenciasGastoExportacion(array $arrData) {
    $textos = [];
    foreach ($arrData as $seccion) {
        foreach ($seccion['dependencias'] as $dependencia) {
            foreach ($dependencia['cuentas'] as $cuenta) {
                $codigo = $cuenta['vigencia_gasto'] ?? '';
                if ($codigo !== '') {
                    $textos[$codigo] = $codigo.' - '.($codigo == '1' ? 'Vigencia actual' : 'Vigencia '.$codigo);
                }
            }
        }
    }
    ksort($textos);
    return implode(', ', $textos);
}

function getPttoRubroFormato($parametros,$data){
    $rubro = [];
    if($parametros['tipo']=="inversion"){
        if($parametros['indicador']){
            $arrIndicador = $data['indicador'];
            $arrSubprograma = $data['subprograma'];
            $indicador = "$arrSubprograma[0].$arrSubprograma[1].$arrIndicador[2].$arrIndicador[3]";
            if($parametros['subprograma']){
                $indicador = "$arrSubprograma[0].$arrSubprograma[1].$arrSubprograma[2].$arrIndicador[2].$arrIndicador[3]";
            }
            $rubro[] = $indicador;
        }
        if($parametros['bpin']){$rubro[] = $data['bpim'];}
        if($parametros['meta']){if($data['meta'] != 0){$rubro[] = $data['meta'];}}
        if($parametros['fuente']){$rubro[] = $data['fuente'];}
        if($parametros['dependencia']){$rubro[] = $data['dependencia'];}
        if($parametros['vigencia']){$rubro[] = $data['vigencia_gasto'];}
        if($parametros['medio_pago']){$rubro[] = $data['medio_pago'];}
    }else if($parametros['tipo']=="funcionamiento" || $parametros['tipo']=="ingreso"){
        if($parametros['cuenta']){$rubro[] = $data['cuenta'];}
        if($parametros['fuente']){$rubro[] = $data['fuente'];}
        if($parametros['dependencia']){$rubro[] = $data['dependencia'];}
        if($parametros['vigencia']){$rubro[] = $data['vigencia_gasto'];}
        if($parametros['medio_pago']){$rubro[] = $data['medio_pago'];}
    }
    $rubro = implode("-",$rubro);
    return $rubro;
}
