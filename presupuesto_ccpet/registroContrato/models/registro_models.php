<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../Librerias/core/Mysql.php';
    require_once '../../../funciones.inc';
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    session_start();

    class cdpModel extends Mysql {
        private $cedula;
        private $vigencia;
        private $versionGastos;
        private $versionFuentes;

        function __construct(){
            parent::__construct();
            $this->cedula = $_SESSION["cedulausu"];
            $this->vigencia = getVigenciaUsuario($this->cedula);
            $this->versionGastos = getVersionGastosCcpet();
            $this->versionFuentes = getVersionFuentesCcpet();
        }

        /* Read data */
        public function get_cdps() {
            $data = [];
            $sql = "SELECT cdp.consvigencia, cdp.fecha, cdp.objeto, cdp.valor
            FROM ccpetcdp cdp
            INNER JOIN ccp_registro_contrato re ON cdp.consvigencia = re.cdp AND cdp.vigencia = re.vigencia
            WHERE cdp.tipo_mov = '201' AND (re.cdp = 0 OR re.cdp != '') AND re.estado <> 'N'
            ORDER BY cdp.consvigencia DESC";
            $cdps = $this->select_all($sql);

            foreach ($cdps as &$cdp) {
                if ($this->valida_exist_cdp($cdp["consvigencia"]) == 0) {
                    $dataArray = array(
                        "consvigencia" => $cdp["consvigencia"],
                        "fecha" => $cdp["fecha"],
                        "objeto" => $cdp["objeto"],
                        "valor" => $cdp["valor"],
                        "bpim" => $this->get_bpim_and_area($cdp["consvigencia"])["bpim"],
                        "area" => $this->get_bpim_and_area($cdp["consvigencia"])["area"],
                        "nombre_area" => $this->get_nombre_area($this->get_bpim_and_area($cdp["consvigencia"])["area"])
                    );

                    array_push($data, $dataArray);
                }
            }

            return $data;
        }

        function getTercerosContratos(){
            $con = new Mysql();
            $sql = "SELECT *,cedulanit as codigo,CASE WHEN razonsocial IS NULL OR razonsocial = ''
            THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
            ELSE razonsocial END AS nombre
            FROM terceros";
            $request = $con->select_all($sql);
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total ; $i++) {
                    $sql = "SELECT ban.codigo, ban.nombre,te.numero_cuenta as cuenta
                    FROM teso_cuentas_terceros te
                    LEFT JOIN hum_bancosfun ban ON ban.codigo =te.codigo_banco
                    WHERE id_tercero = {$request[$i]['id_tercero']}";
                    $request[$i]['cuentas']= $con->select_all($sql);
                    $request[$i]['nombre'] = preg_replace("/\s+/", " ", trim($request[$i]['nombre']));
                }
            }
            return $request;
        }

        function getSearchTercerosContratos($tercero) {
            $con = new Mysql();
            $tercero = trim($tercero);

            $sql = "SELECT *, cedulanit as codigo,
                    CASE
                        WHEN razonsocial IS NULL OR razonsocial = ''
                        THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
                        ELSE razonsocial
                    END AS nombre
                    FROM terceros
                    WHERE
                        concat_ws(' ', nombre1,nombre2,apellido1,apellido2,razonsocial,cedulanit) LIKE '%".$tercero."%'
                    LIMIT 100";

            $request = $con->select_all($sql);

            if (!empty($request)) {
                $total = count($request);
                for ($i = 0; $i < $total; $i++) {
                    $idTercero = intval($request[$i]['id_tercero']);
                    $sql = "SELECT ban.codigo, ban.nombre, te.numero_cuenta as cuenta
                            FROM teso_cuentas_terceros te
                            LEFT JOIN hum_bancosfun ban ON ban.codigo = te.codigo_banco
                            WHERE id_tercero = {$idTercero}";
                    $request[$i]['cuentas'] = $con->select_all($sql);
                    $request[$i]['nombre'] = preg_replace("/\s+/", " ", trim($request[$i]['nombre']));
                }
            }

            return $request;
        }

        public function get_areas() {
            $sql = "SELECT codarea AS codigo, nombrearea AS nombre FROM planacareas WHERE estado = 'S' ORDER BY codarea";
            $data = $this->select_all($sql);
            return $data;
        }

        public function getContratos($tipo) {
            if($tipo == "gobernacion"){
                $sql = "SELECT * FROM ccp_contratos_gobernacion";
            }else{
                $sql = "SELECT * FROM ccp_contratos_secop";
            }
            $data = $this->select_all($sql);
            return $data;
        }

        /* valida si el cdp ya existe en el registro de contrato */
        private function valida_exist_cdp($cdp) {
            $sql = "SELECT COUNT(*) AS total_row FROM ccp_registro_contrato WHERE cdp = '$cdp' AND vigencia = '$this->vigencia' AND estado <> 'N'";
            $data = $this->select($sql);
            return $data["total_row"];
        }

        private function get_bpim_and_area($cdp) {
            $sql = "SELECT bpim, area FROM ccpetcdp_detalle WHERE consvigencia = '$cdp' AND vigencia = '$this->vigencia' LIMIT 1";
            $data = $this->select($sql);
            return $data;
        }

        private function get_nombre_area($codArea) {
            $sql = "SELECT nombrearea FROM planacareas WHERE codarea = '$codArea'";
            $data = $this->select($sql);
            return $data["nombrearea"];
        }

        public function get_data_solicitud($codCdp) {
            $idSolicitud = $this->get_id_solicitud($codCdp);
            $sql = "SELECT id,id_paa, tipo_contrato_o_acto AS tipo_documento, tipo_contrato, numero_acto, fecha_acto FROM plan_solicitud_cdp WHERE id = '$idSolicitud'";
            $data = $this->select($sql);
            if ($data["id_paa"] != 0) {
                $paa = $this->get_paa($data["id_paa"]);
                $data["codigo_paa"] = $paa["codigo"];
                $data["nombre_modalidad"] = $paa["nombre_modalidad"];
                $data["duracion"] = $paa["duracionest"];
            } else {
                $data["codigo_paa"] = "0";
                $data["nombre_modalidad"] = "NO APLICA";
                $data["duracion"] = 0;
            }
            return $data;
        }

        private function get_id_solicitud($codCdp) {
            $sql = "SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE consecutivo = '$codCdp' AND vigencia = '$this->vigencia'";
            $data = $this->select($sql);
            return $data["id_solicitud_cdp"];
        }

        private function get_paa($idPaa) {
            $sql = "SELECT paa.codplan AS codigo, modalidad.nombre AS nombre_modalidad, paa.duracionest FROM contraplancompras AS paa INNER JOIN plan_modalidad_seleccion AS modalidad ON paa.modalidad = modalidad.codigo WHERE paa.id = '".$idPaa."'";
            $data = $this->select($sql);
            return $data;
        }

        private function get_search_consecutivo($vigencia) {
            $sql = "SELECT MAX(codigo) AS consecutivo FROM ccp_registro_contrato WHERE vigencia = '$vigencia'";
            $data = $this->select($sql);
            return $data["consecutivo"];
        }

        private function get_terceroId($documento){
            $sql = "SELECT id_tercero FROM terceros WHERE cedulanit = '$documento'";
            $data = $this->select($sql);
            return $data["id_tercero"];
        }

        public function get_bancos($documento) {
            $terceroId = $this->get_terceroId($documento);
            $sql = "SELECT tipo_cuenta, codigo_banco, numero_cuenta FROM teso_cuentas_terceros WHERE id_tercero = $terceroId";
            $data = $this->select_all($sql);
            return $data;
        }

        private function get_acto_adm($cdp) {
            $idSolicitud = $this->get_id_solicitud($cdp);
            $idSolicitud = $idSolicitud == "" ? 0 : $idSolicitud;
            $sql_solicitud = "SELECT numero_acto FROM plan_solicitud_cdp WHERE id = $idSolicitud";
            $acto_adm = $this->select($sql_solicitud)["numero_acto"];
            return $acto_adm;
        }

        public function get_data_search($intPaginas,$intPaginaNow,$strCdp,$strContrato,$strBuscar,$strTercero,$strCodigo) {
            $sql = "SELECT vigencia, codigo, fecha, cdp, contrato, tercero, objeto, valor, estado, id
            FROM ccp_registro_contrato
            WHERE vigencia = '$this->vigencia'
            ORDER BY codigo DESC";
             $limit ="";
             $intInicio = ($intPaginaNow-1)*$intPaginas;
             if($intPaginas != 0){
                 $limit = " LIMIT $intInicio,$intPaginas";
             }
             $sql = "SELECT
                cab.vigencia,
                cab.codigo,
                cab.cdp,
                cab.contrato,
                cab.tercero,
                cab.objeto,
                cab.valor,
                cab.estado,
                cab.id,DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha
                FROM ccp_registro_contrato cab
                LEFT JOIN terceros t ON t.cedulanit = cab.tercero
                WHERE CONCAT(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial,t.cedulanit) LIKE '%$strTercero%' AND
                cab.objeto LIKE '$strBuscar%' AND cab.id LIKE '$strCodigo%' AND cab.contrato LIKE '$strContrato%'
                AND cab.cdp LIKE '$strCdp%' ORDER BY id DESC $limit";

             $sqlTotal = "SELECT
                cab.vigencia,
                cab.codigo,
                cab.cdp,
                cab.contrato,
                cab.tercero,
                cab.objeto,
                cab.valor,
                cab.estado,
                cab.id,DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha
                FROM ccp_registro_contrato cab
                LEFT JOIN terceros t ON t.cedulanit = cab.tercero
                WHERE CONCAT(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial,t.cedulanit) LIKE '%$strTercero%' AND
                cab.objeto LIKE '$strBuscar%' AND cab.id LIKE '$strCodigo%' AND cab.contrato LIKE '$strContrato%'
                AND cab.cdp LIKE '$strCdp%' ORDER BY id DESC";

             $requestFull = $this->select_all($sqlTotal);
             $totalRecords = count($requestFull);
             $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
             $totalPages = $totalPages == 0 ? 1 : $totalPages;
             $data = $this->select_all($sql);

             $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
             if ($startPage + CANT_BTNS - 1 > $totalPages) {
                 $startPage = max(1, $totalPages - CANT_BTNS + 1);
             }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            foreach ($data as &$d) {
                $d["acto_adm"] = $this->get_acto_adm($d["cdp"]);
                $d["beneficiario"] = getNombreTercero($d["tercero"]);
            }

            $arrResponse = array(
                "data"=>$data,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages,
                "full_data"=>$requestFull,
                "total_records"=>$totalRecords,
            );
            return $arrResponse;
        }

        public function get_data_edit($id) {
            $sql = "SELECT
                codigo AS consecutivo,
                contrato,
                fecha,
                cdp,
                tercero,
                valor,
                plazo,
                plazo_dias,
                garantias,
                objeto,
                forma_pago,
                cuenta_banco,
                estado,
                fecha_inicio,
                fecha_terminacion,
                secop_codigo,
                secop_url,
                es_adicion,
                vigencia,
                tipo_documento,
                tipo_contrato,
                supervisor,
                ingresa_almacen,
                tipo_contrato_gobernacion,
                tipo_secop,
                cesion_contrato
            FROM ccp_registro_contrato
            WHERE id =$id";
            $data = $this->select($sql);

            $idSolicitud = $this->get_id_solicitud($data["cdp"]);

            $sql_solicitud = "SELECT id,tipo_contrato_o_acto AS tipo_documento, tipo_contrato, numero_acto, fecha_acto, id_paa FROM plan_solicitud_cdp WHERE id = '$idSolicitud'";
            $data_solicitud = $this->select($sql_solicitud);

            $data["tipo_documento"] = $data_solicitud["tipo_documento"] == '' ? $data["tipo_documento"] : $data_solicitud["tipo_documento"];
            $data["tipo_contrato"] = $data_solicitud["tipo_contrato"] == '' ? $data["tipo_contrato"] : $data_solicitud["tipo_contrato"];
            $data["numero_acto"] = $data_solicitud["numero_acto"];
            $data["fecha_acto"] = $data_solicitud["fecha_acto"];
            $paa = $this->get_paa($data_solicitud["id_paa"]);
            $data["codigo_paa"] = $paa["codigo"] == 0 ? "NO APLICA" : $paa["codigo"];
            $data["nombre_modalidad"] = $paa["codigo"] == 0 ? "NO APLICA" : $paa["nombre_modalidad"];
            $data["nombre_tercero"] = getNombreTercero($data["tercero"]);
            $data['id_solicitud'] = $data_solicitud['id'];

            $data["nombre_supervisor"] = getNombreTercero($data["supervisor"]);
            $data["nombre_cesion"] = $data["cesion_contrato"] != "" ? getNombreTercero($data["cesion_contrato"]) : "";

            $infoTercero = $this->get_infor_tercero($data["tercero"]);
            $data["banco"] = $infoTercero["banco"];
            $data["tipo_cuenta"] = $infoTercero["tipo_cuenta"];
            $data["numero_cuenta"] = $infoTercero["numero_cuenta"];
            $data["departamento"] = $infoTercero["departamento"];
            $data["municipio"] = $infoTercero["municipio"];
            $data["tipodoc"] = $infoTercero["tipodoc"];
            $data["direccion"] = $infoTercero["direccion"];
            $data["telefono"] = $infoTercero["celular"];
            $data["email"] = $infoTercero["email"];

            $sqlrInfoRubro = "SELECT DET.indicador_producto, DET.bpim, DET.fuente, DET.cuenta, CDP.fecha FROM ccpetcdp AS CDP, ccpetcdp_detalle AS DET
            WHERE CDP.consvigencia = DET.consvigencia AND CDP.vigencia = DET.vigencia AND CDP.consvigencia = '$data[cdp]' AND CDP.vigencia = '$data[vigencia]' GROUP BY DET.cuenta, DET.fuente, DET.bpim, DET.indicador_producto";
            $infoRubro = $this->select_all($sqlrInfoRubro);
            $infoTexto = '';
            foreach ($infoRubro as &$rubro) {
                if($rubro["indicador_producto"] != ''){
                    $infoTexto .= $rubro["indicador_producto"].'-'.$rubro["bpim"].'-'.$rubro["fuente"].', ';
                }else{
                    $infoTexto .= $rubro["cuenta"].'-'.$rubro["fuente"].', ';
                }
            }
            $data["info_rubro"] = $infoTexto;
            $data["fecha_cdp"] = $infoRubro[0]["fecha"];

            $data["codAreaSupervisor"] = $this->get_area_supervisor($data["supervisor"]);

            return $data;
        }

        public function get_infor_tercero($documento){
            $sql = "SELECT TER.*, CASE WHEN TER.razonsocial IS NULL OR TER.razonsocial = ''
            THEN CONCAT(TER.nombre1,' ',TER.nombre2,' ',TER.apellido1,' ',TER.apellido2)
            ELSE TER.razonsocial END AS nombre, DI.nombre AS tipodoc, DPTO.nombredpto AS departamento, DM.nom_mnpio AS municipio, TCT.numero_cuenta, TCT.tipo_cuenta, HB.nombre AS banco FROM terceros AS TER 
            INNER JOIN docindentidad AS DI ON DI.id_tipodocid = TER.tipodoc
            INNER JOIN danedpto AS DPTO ON DPTO.danedpto = TER.depto
            INNER JOIN danemnpio AS DM ON DM.danemnpio = TER.mnpio AND DM.danedpto = TER.depto
            INNER JOIN teso_cuentas_terceros AS TCT ON TCT.id_tercero = TER.id_tercero
            INNER JOIN hum_bancosfun AS HB ON HB.codigo = TCT.codigo_banco
            WHERE TER.cedulanit = '$documento'";
            $data = $this->select($sql);
            return $data;
        }

        public function get_data_edit_items($codigo) {
            $sql = "SELECT descripcion, unidad, cantidad, valor_unitario AS valor, valor_total AS subtotal FROM ccp_registro_contrato_det WHERE codigo = $codigo AND (cod_articulo = 0 OR cod_articulo IS NULL OR cod_articulo = '')";
            return $this->select_all($sql);
        }

        public function get_data_edit_articulos($codigo) {
            $sql = "SELECT cod_articulo AS codigo_articulo, descripcion AS nombre_articulo, unidad AS unidad_medida, cantidad, valor_unitario, valor_total AS subtotal FROM ccp_registro_contrato_det WHERE codigo = $codigo AND cod_articulo > 0";
            return $this->select_all($sql);
        }

        public function get_data_edit_det($codigo, $ingresaAlmacen) {
            if ($ingresaAlmacen == 'N') return $this->get_data_edit_items($codigo);
            else return $this->get_data_edit_articulos($codigo);
        }

        public function get_consecutivos() {
            $sql = "SELECT id FROM ccp_registro_contrato";
            $data = $this->select_all($sql);
            return $data;
        }
        public function selectDetAdiciones($intConsecutivo){
            $sql = "SELECT cdp.consvigencia, cdp.fecha, cdp.objeto, cab.valor,
            cab.meses,
            cab.dias,
            DATE_FORMAT(cdp.fecha,'%d/%m/%Y') as fecha,
            det.area,
            det.bpim,
            plan.nombrearea as nombre_area
            FROM ccp_registro_contrato_adiciones cab
            LEFT JOIN ccpetcdp cdp ON cdp.consvigencia = cab.cdp
            LEFT JOIN ccp_registro_contrato re ON cdp.consvigencia = re.cdp AND cdp.vigencia = re.vigencia
            LEFT JOIN ccpetcdp_detalle det ON det.consvigencia = cdp.consvigencia  AND det.vigencia = cdp.vigencia
            LEFT JOIN planacareas plan ON det.area = plan.codarea
            WHERE cab.codigo = $intConsecutivo
            GROUP BY cdp.consvigencia ORDER BY cab.id";
            $request = $this->select_all($sql);
            foreach ($request as &$data) { $data['valor_format'] = formatNum($data['valor']); }
            return $request;
        }

         public function getAllArticulos(int $limitePagina, int $paginaActual, string $articulo, string $unspsc) {
            $limit = $searchArticulo = $searchUnspsc = $inicio = "";

            $inicio = ($paginaActual - 1) * $limitePagina;

            if ($limitePagina != "") {
                $limit = "LIMIT $inicio, $limitePagina";
            }

            if ($articulo != "") {
                $searchArticulo = "AND CONCAT(grupoinven, codigo) LIKE '$articulo%' OR nombre LIKE '%$articulo%'";
            }

            if ($unspsc != "") {
                $searchUnspsc = "AND codunspsc LIKE '$unspsc'";
            }

            $sql_articulos = "SELECT CONCAT(grupoinven, codigo) AS cod_articulo, nombre, codunspsc FROM almarticulos WHERE estado = 'S' $searchArticulo $searchUnspsc $limit";
            $row_articulos = $this->select_all($sql_articulos);

            foreach ($row_articulos as $key => $articulo) {
                $sql_unidad = "SELECT unidad FROM almarticulos_det WHERE articulo = $articulo[cod_articulo]";
                $row_unidad = $this->select($sql_unidad);
                $row_articulos[$key]["unidad"] = $row_unidad["unidad"];
                $lower_name = mb_strtolower($articulo["nombre"], 'UTF-8');
                $name = ucfirst($lower_name);
                $row_articulos[$key]["nombre"] = $name;
            }

            $sql_total = "SELECT COUNT(*) AS total_row FROM almarticulos WHERE estado = 'S' $searchArticulo $searchUnspsc";
            $total_registros = $this->select($sql_total)["total_row"];
            $totalPaginas = intval($total_registros > 0 ? ceil($total_registros/$limitePagina) : 0);
            $totalPaginas = $totalPaginas == 0 ? 1 : $totalPaginas;
            $startPage = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPaginas) {
                $startPage = max(1, $totalPaginas - CANT_BTNS + 1);
            }
            $limitePaginas = min($startPage + CANT_BTNS, $totalPaginas+1);

            return array(
                "articulos" => $row_articulos,
                "start_page"=>$startPage,"limit_page"=>$limitePaginas,"total_pages"=>$totalPaginas
            );
        }

        public function getDatosArticulo($codigoArticulo) {
            $sql = "
                SELECT
                    cab.nombre,
                    det.unidad
                FROM
                    almarticulos AS cab
                INNER JOIN
                    almarticulos_det AS det
                    ON CONCAT(cab.grupoinven, cab.codigo) = det.articulo
                WHERE
                    CONCAT(cab.grupoinven, cab.codigo) = $codigoArticulo
            ";
            $result = $this->select($sql);
            return $result;
        }

        /* Create data */
        public function insert_cab($data, $items, $articulos = []) {
            $vigencia = date("Y", strtotime($data["fecha"]));
            $consecutivo = $this->get_search_consecutivo($vigencia);
            $sql = "INSERT INTO ccp_registro_contrato (
            codigo, 
            contrato, 
            fecha,
            vigencia, 
            cdp, 
            tercero, 
            valor, 
            plazo, 
            plazo_dias, 
            garantias,
            objeto, 
            estado, 
            forma_pago, 
            cuenta_banco,
            fecha_inicio,
            fecha_terminacion,
            secop_codigo,
            secop_url,
            tipo_documento,
            tipo_contrato, 
            supervisor, 
            ingresa_almacen,
            tipo_contrato_gobernacion,
            tipo_secop,
            cesion_contrato
            ) VALUES (?,?,?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ? ,? ,?, ?, ?, ?, ?, ?, ?,?)";
            
            $cab = [
                $consecutivo + 1,
                $data["contrato"],
                $data["fecha"],
                $vigencia,
                $data["cdp"],
                $data["tercero"],
                $data["valor"],
                $data["plazo"],
                $data["plazo_dias"],
                $data["garantias"],
                $data["objeto"],
                "S",
                $data["formaPago"],
                $data["cuentaBanco"],
                $data['fecha_inicio'],
                $data['fecha_terminacion'],
                $data['secop_codigo'],
                $data['secop_url'],
                $data['tipo_documento'],
                $data['tipo_contrato'],
                $data['supervisor'],
                $data['ingresa_almacen'],
                $data['tipo_contrato_gobernacion'],
                $data['tipo_secop'],
                $data['cesion_contrato']
            ];

            $id = $this->insert($sql, $cab);
            $this->create_auditoria("Crear", $consecutivo + 1);
            if ($id > 0) {
                $this->insert_items($items, $consecutivo + 1, '', $data['ingresa_almacen'], $articulos);
            }

            return $id;
        }
        public function update_cab($intConsecutivo,$data, $items,$arrAdiciones, $articulos = []) {
            $sqlSolicitud = "UPDATE plan_solicitud_cdp SET tipo_contrato_o_acto =?,tipo_contrato=?,numero_acto=?,fecha_acto=? WHERE id = $data[id_solicitud]";
            $this->update($sqlSolicitud,[$data['tipo_documento'],$data['tipo_contrato'],$data['numero_acto'],$data['fecha_acto']]);
            $vigencia = date("Y", strtotime($data["fecha"]));

            $sql = "UPDATE ccp_registro_contrato SET 
            contrato=?, 
            fecha=?, 
            vigencia=?, 
            cdp=?, 
            tercero=?, 
            valor=?, 
            plazo=?, 
            plazo_dias=?, 
            garantias=?,
            objeto=?,
            forma_pago=?, 
            cuenta_banco=?,
            fecha_inicio=?,
            fecha_terminacion=?,
            secop_codigo=?,
            secop_url=?,
            es_adicion=?, 
            tipo_documento=?, 
            tipo_contrato=?, 
            supervisor=?, 
            ingresa_almacen = ?,
            tipo_contrato_gobernacion =?,
            tipo_secop =?,
            cesion_contrato =?
            WHERE codigo = $intConsecutivo AND vigencia = '$vigencia'";
            
            $cab = [
                $data["contrato"],
                $data["fecha"],
                $vigencia,
                $data["cdp"],
                $data["tercero"],
                $data["valor"],
                $data["plazo"],
                $data["plazo_dias"],
                $data["garantias"],
                $data["objeto"],
                $data["formaPago"],
                $data["cuentaBanco"],
                $data['fecha_inicio'],
                $data['fecha_terminacion'],
                $data['secop_codigo'],
                $data['secop_url'],
                $data['es_adicion'],
                $data['tipo_documento'],
                $data['tipo_contrato'],
                $data['supervisor'],
                $data['ingresa_almacen'],
                $data['tipo_contrato_gobernacion'],
                $data['tipo_secop'],
                $data["cesion_contrato"]
            ];

            $request = $this->update($sql, $cab);
            $this->create_auditoria("Editar", $intConsecutivo);
            if ($request > 0) {
                $this->insert_items($items, $intConsecutivo,$arrAdiciones, $data['ingresa_almacen'], $articulos);
            }

            return $request;
        }
        private function insert_items($items, $consecutivo,$arrAdiciones = [], $ingresaAlmacen = '', $articulos = []) {
            $this->delete("DELETE FROM ccp_registro_contrato_det WHERE codigo = $consecutivo");
            $this->delete("DELETE FROM ccp_registro_contrato_adiciones WHERE codigo = $consecutivo");

            if (empty($articulos) && $ingresaAlmacen == 'S' && !empty($items)) {
                $articulos = $items;
                $items = [];
            }

            if (!empty($items) && is_array($items)) {
                $sql = "INSERT INTO ccp_registro_contrato_det (codigo, descripcion, unidad, cantidad, valor_unitario, valor_total) VALUES (?, ?, ?, ?, ?, ?)";
                foreach ($items as $item) {
                    $data = [
                        $consecutivo,
                        $item["descripcion"],
                        $item["unidad"],
                        $item["cantidad"],
                        $item["valor"],
                        $item["subtotal"]
                    ];
                    $this->insert($sql, $data);
                }
            }

            if (!empty($articulos) && is_array($articulos)) {
                $sql = "INSERT INTO ccp_registro_contrato_det (codigo, cod_articulo, descripcion, unidad, cantidad, valor_unitario, valor_total) VALUES (?, ?, ?, ?, ?, ?, ?)";
                foreach ($articulos as $item) {
                    $data = [
                        $consecutivo,
                        $item['codigo_articulo'],
                        $item["nombre_articulo"],
                        $item["unidad_medida"],
                        $item["cantidad"],
                        $item["valor_unitario"],
                        $item["subtotal"]
                    ];
                    $this->insert($sql, $data);
                }
            }

            if (!empty($arrAdiciones) && is_array($arrAdiciones)) {
                $sql = "INSERT INTO ccp_registro_contrato_adiciones (codigo, cdp,meses,dias,valor) VALUES (?, ?,?,?,?)";
                foreach ($arrAdiciones as $item) {
                    $data = [$consecutivo,$item["consvigencia"],$item['meses'],$item['dias'],$item['valor']];
                    $this->insert($sql, $data);
                }
            }
        }
        public function insertDocumento(int $intCodigo,string $strNombreTipo,string $strTipo,string $strRuta){
            $sql = "INSERT INTO ccp_registro_contrato_documentos(codigo,nombre_tipo,tipo,ruta) VALUES(?,?,?,?)";
            $arrData = [$intCodigo,$strNombreTipo,$strTipo,$strRuta];
            $this->insert($sql,$arrData);
        }
        public function selectDocumento(int $intCodigo,string $strNombreTipo,string $strTipo){
            $sql = "SELECT ruta FROM ccp_registro_contrato_documentos
            WHERE codigo = $intCodigo AND nombre_tipo = '$strNombreTipo' AND tipo = '$strTipo'
            ORDER BY id DESC";
            $request = $this->select($sql);
            return !empty($request) ? $request['ruta'] : "";
        }
        private function create_auditoria(string $accion, int $consecutivo) {
            HelperVarios::auditoria($consecutivo, $accion,"Registro de contratos");
        }

        /* Update data */
        public function anula_registro($id) {
            $sql_consecutivo = "SELECT codigo FROM ccp_registro_contrato WHERE id = $id";
            $data = $this->select($sql_consecutivo);
            $consecutivo = $data["codigo"];

            $sql = "UPDATE ccp_registro_contrato SET estado = ? WHERE id = $id";
            $result = $this->update($sql, ["N"]);
            $this->create_auditoria("Anular", $consecutivo);
            return $result;
        }

        public function get_area_supervisor($cedulaSupervisor){
            $sql = "SELECT PC.nombrecargo AS nombre_area
            FROM  planaccargos AS PC 
            INNER JOIN planestructura_terceros AS PT ON PC.codcargo = PT.codcargo
            WHERE PT.cedulanit = '$cedulaSupervisor' AND PT.estado = 'S' LIMIT 1";
            $data = $this->select($sql);
            return $data;
        }

        /* Delate data */

    }
?>
