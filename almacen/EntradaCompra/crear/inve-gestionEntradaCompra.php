<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if($_POST){
        $obj = new Articulo();
        if($_POST['action']=="search"){
            $currentPage = intval($_POST['page']);
            $obj->search($_POST['search'],$currentPage,$_POST['option']);
        }else if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action'] =="getDebt"){
            $obj->getDebt($_POST['id'],$_POST['centro']);
        }else if($_POST['action'] == "save"){
            $obj->save($_POST['entrada']);
        }else if($_POST['action'] == "registros"){
            echo json_encode($obj->selectRegistros($_POST['vigencia']),JSON_UNESCAPED_UNICODE);
        } else if($_POST['action'] == "getArticulosContrato") {
            $obj->articulosEnRegistroContrato();
        }
    }

    class Articulo{
        private $linkbd;
        private $strCodigoArticulo;
        private $strCodigoGrupo;
        private $strCodigoCentro;
        private $strVigencia;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
            $this->strVigencia = date("Y");
        }
        public function search(string $search,int $currentPage,string $type){
            if(!empty($_SESSION)){
                $perPage = 200;
                $startRows = ($currentPage-1) * $perPage;
                $totalRows = 0;
                if($type == "cod_articulo"){
                    $sql = "SELECT nombre, CONCAT(grupoinven,codigo) as codigo_articulo
                    FROM almarticulos WHERE CONCAT(grupoinven,codigo) = '$search'";
                    $request = (($__q = mysqli_query($this->linkbd, $sql)) ? $__q->fetch_assoc() : null);
                    $strArticuloCod = $request['codigo_articulo'];

                    $request['unidad'] = ((($__q = mysqli_query(
                        $this->linkbd,
                        "SELECT unidad FROM almarticulos_det WHERE articulo = '$strArticuloCod'"
                    )) && ($__r = $__q->fetch_assoc())) ? ($__r['unidad'] ?? null) : null);
                    $arrResponse = array("status"=>true,"data"=>$request);
                }else{
                    $sql = "SELECT nombre, CONCAT(grupoinven,codigo) as codigo_articulo
                    FROM almarticulos
                    WHERE nombre like '$search%' OR CONCAT(grupoinven,codigo) like '$search%'
                    ORDER BY length(codigo),codigo DESC LIMIT $startRows, $perPage";
                    $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
                    $totalArticulos = count(is_array($request ?? null) ? $request : []);
                    for ($i=0; $i < $totalArticulos; $i++) {
                        $strArticuloCod = $request[$i]['codigo_articulo'];
                        $request[$i]['unidad'] = ((($__q = mysqli_query(
                            $this->linkbd,
                            "SELECT unidad FROM almarticulos_det WHERE articulo = '$strArticuloCod'"
                        )) && ($__r = $__q->fetch_assoc())) ? ($__r['unidad'] ?? null) : null);
                    }
                    $totalRows = intval(((($__q = mysqli_query($this->linkbd,
                        "SELECT count(*) as total
                        FROM almarticulos
                        WHERE nombre like '$search%' OR CONCAT(grupoinven,codigo) like '$search%' ")) && ($__r = $__q->fetch_assoc())) ? ($__r['total'] ?? null) : null));

                    $totalPages = $totalRows > 0 ? ceil($totalRows/$perPage) : 1;
                    $arrResponse = array("status"=>true,"data"=>$request,"total"=>$totalRows,"total_pages"=>$totalPages);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrArticulos = $this->selectArticulos();
                $request['articulos'] = $arrArticulos['articulos'];
                $request['articulos_resultados'] = $arrArticulos['resultados'];
                $request['articulos_paginas'] =$arrArticulos['paginas'];
                $request['centros'] = $this->selectCentros();
                $request['bodegas'] = $this->selectBodegas();
                $request['consecutivo'] = $this->selectConsecutivo();
                $request['rev_consecutivo'] = $this->selectRevConsecutivo();
                $request['documentos_entradas'] = $this->selectDocumentos();
                $request['registros'] = $this->selectRegistros();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getDebt($id,$centro){
            $this->strCodigoCentro = $centro;
            $this->strCodigoGrupo = substr($id,0,4);
            $request = ((($__q = mysqli_query(
                $this->linkbd,
                "SELECT t2.cuenta, MAX(t2.fechainicial) as fecha
                FROM conceptoscontables_det t2
                INNER JOIN almgrupoinv t1
                ON t1.concepent = t2.codigo
                WHERE t1.codigo ='$this->strCodigoGrupo' AND t2.cc = '$this->strCodigoCentro'
                AND t2.debito = 'S' AND t2.modulo = '5' AND t2.tipo='AE'"
            )) && ($__r = $__q->fetch_assoc())) ? ($__r['cuenta'] ?? null) : null);
            echo json_encode($request,JSON_UNESCAPED_UNICODE);
            die();
        }

        public function articulosEnRegistroContrato() {
            if(!empty($_SESSION)) {
                $codigoCdp = $_POST['codigo_cdp'];
                $vigencia = $_POST['vigencia'];
                $credito = $_POST['credito'];

                $articulos = $this->getArticulosRegistroContrato($vigencia, $codigoCdp, $credito);

                if ($articulos != false) {
                    $arrResponse = array('status' => true, 'data' => $articulos);
                } else {
                    $arrResponse = array('status' => false);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save($data){
            if(!empty($_SESSION)){
                $arrData = json_decode($data,true);
                //dep($arrData);exit;
                if(empty($arrData['cabecera']) || empty($arrData['detalle'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $arrCabecera = $arrData['cabecera'];
                    $arrDetalle = $arrData['detalle'];
                    $arrRegistro = $arrCabecera['registro'];
                    if(empty($arrRegistro['idrp']) || empty($arrRegistro['centro'])
                    || empty($arrRegistro['bodega']) || empty($arrRegistro['total'])){
                        $arrResponse = array("status"=>false,"msg"=>"Error de información registro.");
                    }else if(empty($arrCabecera['consecutivo']) || empty($arrCabecera['fecha'])
                    || empty($arrCabecera['descripcion'])){
                        $arrResponse = array("status"=>false,"msg"=>"Error de cabecera.");
                    }else if(empty($arrDetalle)){
                        $arrResponse = array("status"=>false,"msg"=>"Error de artículos.");
                    }else{
                        /**********CABECERA***********/
                        $arrDate = explode("/",$arrCabecera['fecha']);
                        $strFecha = ((($__d = date_create($arrDate[2]."-".$arrDate[1]."-".$arrDate[0])) !== false) ? date_format($__d, "Y-m-d") : "");
                        $strVigencia = $arrDate[2];
                        $strDescripcion = $arrCabecera['descripcion'];
                        $intConsecutivo = $arrCabecera['consecutivo'];
                        $intIdrp = $arrRegistro['idrp'];
                        $strCentro = $arrRegistro['centro'];
                        $strBodega = $arrRegistro['bodega'];
                        $strTipoRegistro = "01";
                        $intTotalUsado = $arrRegistro['total'];
                        $intMov = $arrData['movimiento'];
                        $strUsuario = $_SESSION['cedulausu'];
                        $intTipoComprobante = $intMov == 1 ? 50:2050;
                        $intEstado = 1;
                        $strTercero = $this->selectTercero($strVigencia, $intIdrp);
                        $totalArticulos = count(is_array($arrDetalle ?? null) ? $arrDetalle : []);
                        $intConsecEntrada = 0;
                        if(isset($arrRegistro['entrada_consec'])){
                            $intConsecEntrada = $arrRegistro['entrada_consec'];
                        }
                        $validarBloqueo = $this->validBloqueo($strFecha,$strUsuario);
                        if($validarBloqueo >= 1){
                            $request = $this->insertCompraAlmacen($strFecha,$intMov,$strTipoRegistro,$intIdrp,
                            $intTotalUsado,$strUsuario,$strDescripcion,$intConsecutivo,$strBodega,$strVigencia,$strCentro,$intConsecEntrada);
                            if($request > 0){
                                for ($i=0; $i < $totalArticulos ; $i++) {
                                    $codigo = $intConsecutivo;
                                    $unspsc = $arrDetalle[$i]['codunspsc'];
                                    $codart = $arrDetalle[$i]['codigo'];
                                    $solicitud = $intIdrp;
                                    $cantidad_entrada = $intMov == 1 ? $arrDetalle[$i]['cantidad'] : 0;
                                    $cantidad_salida = $intMov == 3 ? $arrDetalle[$i]['cantidad'] : 0;
                                    $valorunit = $arrDetalle[$i]['valor'];
                                    $valortotal = $arrDetalle[$i]['total'];
                                    $unidad = $arrDetalle[$i]['unidad'];
                                    $tipomov = $intMov;
                                    $tiporeg = $strTipoRegistro;
                                    $bodega = $arrDetalle[$i]['bodega'];
                                    $codcuentacre = $intMov == 1 ? $arrDetalle[$i]['credito'] : $arrDetalle[$i]['debito'];
                                    $cc = $arrDetalle[$i]['centro'];
                                    $concepto = $intMov == 1 ? $arrDetalle[$i]['debito'] : $arrDetalle[$i]['credito'];
                                    $marca = $arrDetalle[$i]['marca'];
                                    $modelo = $arrDetalle[$i]['modelo'];
                                    $serie = $arrDetalle[$i]['serie'];

                                    $request = $this->insertArticuloAlmacen($codigo,$unspsc,$codart,$solicitud,$cantidad_entrada,$cantidad_salida,
                                    $valorunit,$valortotal,$unidad,$tipomov,$tiporeg,$bodega,$codcuentacre,
                                    $cc,$concepto,$marca,$modelo,$serie);
                                }
                                $request_comp = $this->insertComprobante($intConsecutivo,$intTipoComprobante,$strFecha,$strDescripcion,$intTotalUsado,$intEstado,$intConsecEntrada);
                                if($request_comp>0){
                                    $strIdComprobante = $intTipoComprobante." ".$intConsecutivo;
                                    $intEstadoDetalle = 1;
                                    $intNumeroTipo = 1;

                                    for ($i=0; $i < $totalArticulos ; $i++) {
                                        $strDetalle = "Entrada por compra del articulo ".$arrDetalle[$i]['codigo']."-".$arrDetalle[$i]['nombre'];
                                        $this->insertCompDetalleDeb(
                                            $strIdComprobante,
                                            $arrDetalle[$i]['debito'],
                                            $strTercero,
                                            $arrDetalle[$i]['centro'],
                                            $strDetalle,
                                            $intMov == 1 ? $arrDetalle[$i]['total'] : 0,
                                            $intMov == 1 ? 0 : $arrDetalle[$i]['total'],
                                            $intEstadoDetalle,
                                            $strVigencia,
                                            $intTipoComprobante,
                                            $intNumeroTipo,
                                            $arrDetalle[$i]['codigo'],
                                            $arrDetalle[$i]['cantidad'],
                                            $arrDetalle[$i]['bodega'],
                                        );
                                        $this->insertCompDetalleCred(
                                            $strIdComprobante,
                                            $arrDetalle[$i]['credito'],
                                            $strTercero,
                                            $arrDetalle[$i]['centro'],
                                            $strDetalle,
                                            $intMov == 1 ? 0 : $arrDetalle[$i]['total'],
                                            $intMov == 1 ? $arrDetalle[$i]['total'] : 0,
                                            $intEstadoDetalle,
                                            $strVigencia,
                                            $intTipoComprobante,
                                            $intNumeroTipo,
                                            $arrDetalle[$i]['codigo'],
                                            $arrDetalle[$i]['cantidad'],
                                            $arrDetalle[$i]['bodega'],
                                        );
                                    }
                                    if($intMov == 1){
                                        $arrResponse = array("status"=>true,"status_comp"=>true,"msg"=>"Datos guardados correctamente");
                                    }else{
                                        $arrResponse = array("status"=>true,"status_comp"=>true,"msg"=>"Datos reversados correctamente");
                                    }
                                }else{
                                    $arrResponse = array("status"=>true,"status_comp"=>false,"msg"=>"Error, datos guardados en almacén pero no en contabilidad.");
                                }
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténtelo de nuevo.");
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"Fecha bloqueada.");
                        }
                    }
                }
            }else{
                $arrResponse = false;
            }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }
        public function validBloqueo($strFecha,$strUsuario){
            $sql = "SELECT count(*) as valor FROM dominios dom  WHERE dom.nombre_dominio = 'PERMISO_MODIFICA_DOC'  AND dom.valor_final <= '$strFecha'  AND dom.valor_inicial =  '$strUsuario'";
            $request = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['valor'] ?? null) : null);
            return $request;
        }
        public function selectArticulos(){
            $perPage = 200;
            $totalRows = intval(((($__q = mysqli_query($this->linkbd,
                "SELECT count(*) as total
                FROM almarticulos")) && ($__r = $__q->fetch_assoc())) ? ($__r['total'] ?? null) : null));
            $totalPages = $totalRows > 0 ? ceil($totalRows/$perPage) : 1;

            $sql = "SELECT nombre, codunspsc, CONCAT(grupoinven,codigo) as codigo_articulo
            FROM almarticulos WHERE nombre !='' ORDER BY length(codigo),codigo DESC LIMIT 0, $perPage";
            $articulos = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            $totalArticulos = count(is_array($articulos ?? null) ? $articulos : []);
            for ($i=0; $i < $totalArticulos; $i++) {
                $strArticuloCod = $articulos[$i]['codigo_articulo'];
                $articulos[$i]['unidad'] = ((($__q = mysqli_query(
                    $this->linkbd,
                    "SELECT unidad FROM almarticulos_det WHERE articulo = '$strArticuloCod'"
                )) && ($__r = $__q->fetch_assoc())) ? ($__r['unidad'] ?? null) : null);
            }
            $arrData = array("articulos"=>$articulos,"resultados"=>$totalRows,"paginas"=>$totalPages);
            return $arrData;
        }
        public function selectRegistros($vigencia=""){

            if($vigencia!=""){
                $this->strVigencia = $vigencia;
            }

            $arrRegistros = [];
            $requestRD = (($__q = mysqli_query(
                $this->linkbd,
                "SELECT idrp, SUM(valor) as total, vigencia,cuenta_debito as credito
                FROM ccpetdc_detalle
                WHERE vigencia='$this->strVigencia' AND destino_compra='01' GROUP BY idrp")) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            $totalResult = count(is_array($requestRD ?? null) ? $requestRD : []);

            for ($i=0; $i < $totalResult ; $i++) {
                $idRp = $requestRD[$i]['idrp'];
                $strVigencia = $requestRD[$i]['vigencia'];
                $totalRp = 0;
                $requestInve = (($__q = mysqli_query($this->linkbd,
                "SELECT consec, tiporeg FROM almginventario
                WHERE codmov = '".$idRp."' AND fecha LIKE '%".$strVigencia."%' AND tipomov = '1' AND estado = 'S'"))
                ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
                $totalInve = count(is_array($requestInve ?? null) ? $requestInve : []);
                for ($j=0; $j < $totalInve ; $j++) {
                    $intConsecutivo = $requestInve[$j]['consec'];
                    $intTipoRegistro = $requestInve[$j]['tiporeg'];
                    $totalRp+= ((($__q = mysqli_query($this->linkbd,
                        "SELECT SUM(valortotal) as total
                        FROM almginventario_det
                        WHERE codigo = '$intConsecutivo' AND tipomov = '1' AND tiporeg = '$intTipoRegistro' GROUP BY codigo, tiporeg"
                    )) && ($__r = $__q->fetch_assoc())) ? ($__r['total'] ?? 0) : 0);
                }
                if($totalRp < $requestRD[$i]['total']){
                    $registro = (($__q = mysqli_query($this->linkbd,
                    "SELECT DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,detalle,valor,consvigencia, idcdp AS codigo_cdp
                    FROM ccpetrp
                    WHERE consvigencia='$idRp' and vigencia='$this->strVigencia'")) ? $__q->fetch_assoc() : null);
                    $registro['credito'] = $requestRD[$i]['credito'];
                    $registro['saldo'] =$requestRD[$i]['total'] - ((($__q = mysqli_query(
                        $this->linkbd,
                        "SELECT sum(valortotal) as total FROM `almginventario` WHERE estado = 'S' AND codmov = '$idRp' AND tipomov = '1' AND tiporeg ='01' AND vigenciadoc = '$strVigencia'"
                    )) && ($__r = $__q->fetch_assoc())) ? ($__r['total'] ?? null) : null);
                    array_push($arrRegistros,$registro);
                }
            }
            return $arrRegistros;
        }
        public function selectDocumentos(){
            $sql = "SELECT * ,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha FROM almginventario WHERE tipomov = 1 AND tiporeg ='01' AND estado='S' ORDER BY consec DESC";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            if(count(is_array($request ?? null) ? $request : [])){
                $totalDocs = count(is_array($request ?? null) ? $request : []);
                for ($i=0; $i < $totalDocs ; $i++) {
                    $idCodigo = $request[$i]['consec'];
                    $sqlAr = "SELECT *,unspsc as codunspsc,
                    codart as codigo,valorunit as valor,
                    valortotal as total, codcuentacre as credito,
                    cc as centro, concepto as debito, cantidad_entrada as cantidad
                    FROM almginventario_det WHERE tipomov = 1 AND tiporeg='01' AND codigo = $idCodigo ORDER BY id_det DESC";
                    $articulos = (($__q = mysqli_query($this->linkbd, $sqlAr)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
                    $totalArt = count(is_array($articulos ?? null) ? $articulos : []);
                    for ($j=0; $j < $totalArt ; $j++) {
                        $idBodega = $articulos[$j]['bodega'];
                        $idCentro = $articulos[$j]['centro'];
                        $idArticulo = $articulos[$j]['codart'];
                        $articulos[$j]['bodega_nombre'] = ((($__q = mysqli_query($this->linkbd, "SELECT nombre FROM almbodegas WHERE id_cc='$idBodega'")) && ($__r = $__q->fetch_assoc())) ? ($__r['nombre'] ?? null) : null);
                        $articulos[$j]['cc_nombre'] = ((($__q = mysqli_query($this->linkbd, "SELECT nombre FROM centrocosto WHERE id_cc='$idCentro'")) && ($__r = $__q->fetch_assoc())) ? ($__r['nombre'] ?? null) : null);
                        $articulos[$j]['nombre'] = ((($__q = mysqli_query($this->linkbd, "SELECT nombre FROM almarticulos WHERE CONCAT(grupoinven,codigo) = '$idArticulo'")) && ($__r = $__q->fetch_assoc())) ? ($__r['nombre'] ?? null) : null);
                        $articulos[$j]['isSelected'] = true;
                    }
                    $request[$i]['articulos'] = $articulos;
                }
            }
            return $request;
        }
        public function selectBodegas(){
            $sql = "SELECT * FROM almbodegas WHERE estado='S' ORDER BY id_cc";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            return $request;
        }
        public function selectCentros(){
            $sql = "SELECT * FROM centrocosto WHERE estado='S' ORDER BY id_cc";
            $request = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            return $request;
        }
        public function selectTercero($vigencia, $rp){
            $sql = "SELECT tercero FROM ccpetrp WHERE vigencia = '$vigencia' AND consvigencia = $rp";
            $request = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['tercero'] ?? null) : null);
            return $request;
        }
        public function selectRevConsecutivo(){
            $sql = "SELECT consec FROM almginventario WHERE tipomov='3' AND tiporeg='01'
            ORDER BY consec DESC";
            $request = ((($__q = mysqli_query($this->linkbd, $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['consec'] ?? null) : null)+1;
            return $request;
        }
        public function selectConsecutivo(){
            $sql = "SELECT consec FROM almginventario
            WHERE tipomov='1'
            AND tiporeg='01'
            ORDER BY consec DESC";
            $request = ((($__q = mysqli_query($this->linkbd,
                $sql)) && ($__r = $__q->fetch_assoc())) ? ($__r['consec'] ?? null) : null)+1;
            return $request;
        }
        public function insertCompraAlmacen($strFecha,$intMov,$strTipoRegistro,$intIdrp,
            $intTotalUsado,$strUsuario,$strDescripcion,$intConsecutivo,$strBodega,$strVigencia,$strCentro,$intConsecEntrada){
            $chrEstado = "S";
            if($intConsecEntrada > 0){
                mysqli_query($this->linkbd,"UPDATE almginventario SET estado = 'R' WHERE consec = $intConsecEntrada");
                $chrEstado = "R";
            }
            $sql = "INSERT INTO almginventario (fecha,tipomov,tiporeg,codmov,valortotal,usuario,nombre,consec,bodega1,bodega2,vigenciadoc,cc,estado)
                    VALUES('$strFecha','$intMov','$strTipoRegistro','$intIdrp','$intTotalUsado','$strUsuario','$strDescripcion','$intConsecutivo','$strBodega','$strBodega','$strVigencia','$strCentro','$chrEstado')";
            $request = mysqli_query($this->linkbd,$sql);
            return $request;
        }
        public function insertArticuloAlmacen($codigo,$unspsc,$codart,$solicitud,$cantidad_entrada,$cantidad_salida,
        $valorunit,$valortotal,$unidad,$tipomov,$tiporeg,$bodega,$codcuentacre,
        $cc,$concepto,$marca,$modelo,$serie){
            $sql = "INSERT INTO almginventario_det (codigo,unspsc,codart,solicitud,cantidad_entrada,cantidad_salida,
                    valorunit,valortotal,unidad,tipomov,tiporeg,bodega,codcuentacre,
                    cc,concepto,marca,modelo,serie)
                    VALUES ('$codigo','$unspsc','$codart','$solicitud','$cantidad_entrada','$cantidad_salida',
                    '$valorunit','$valortotal','$unidad','$tipomov','$tiporeg','$bodega','$codcuentacre',
                    '$cc','$concepto','$marca','$modelo','$serie')";
            $request = mysqli_query($this->linkbd,$sql);
            return $request;
        }
        public function insertComprobante($intConsecutivo,$intTipoComprobante,$strFecha,$strDescripcion,$intTotalUsado,$intEstado,$intConsecEntrada){
            $sql = "INSERT INTO comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,estado)
            VALUES($intConsecutivo,$intTipoComprobante,'$strFecha','$strDescripcion',$intTotalUsado,$intTotalUsado,$intTotalUsado,$intEstado)";
            $request = mysqli_query($this->linkbd,$sql);
            return $request;
        }
        public function insertCompDetalleDeb($idComprobante,$cuenta,$tercero,$centro,$detalle,
        $valorDeb,$valorCre,$estado,$vigencia,$tipoComp,$numeroTipo,$codigo,$cantidad,$bodega){
            $sql = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,
            vigencia,tipo_comp,numerotipo,numacti,cantarticulo,bodega_ubicacion)
            VALUES('$idComprobante','$cuenta','$tercero','$centro','$detalle',$valorDeb,$valorCre,$estado,'$vigencia',$tipoComp,$numeroTipo,'$codigo',$cantidad,'$bodega')";
            $request = mysqli_query($this->linkbd,$sql);
            return $request;
        }
        public function insertCompDetalleCred($idComprobante,$cuenta,$tercero,$centro,$detalle,
        $valorDeb,$valorCre,$estado,$vigencia,$tipoComp,$numeroTipo,$codigo,$cantidad,$bodega){
            $sql = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,
            vigencia,tipo_comp,numerotipo,numacti,cantarticulo,bodega_ubicacion)
            VALUES('$idComprobante','$cuenta','$tercero','$centro','$detalle',$valorDeb,$valorCre,$estado,'$vigencia',$tipoComp,$numeroTipo,'$codigo',$cantidad,'$bodega')";
            $request = mysqli_query($this->linkbd,$sql);
            return $request;
        }

        public function getArticulosRegistroContrato($vigencia, $codigoCdp, $credito) {
            $codigoCdp = (int)$codigoCdp;

            $sql = "
                SELECT
                    codigo,
                    ingresa_almacen
                FROM
                    ccp_registro_contrato
                WHERE
                    vigencia = '$vigencia'
                    AND cdp = $codigoCdp
            ";

            $result = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_assoc($__q) : null);

            if (!$result || $result['ingresa_almacen'] !== 'S') {
                return false;
            }

            $codigoRegistroContrato = (int)$result['codigo'];

            $sql = "
                SELECT
                    cod_articulo,
                    descripcion,
                    unidad,
                    cantidad,
                    valor_unitario,
                    valor_total
                FROM
                    ccp_registro_contrato_det
                WHERE
                    codigo = $codigoRegistroContrato
            ";

            $rows = (($__q = mysqli_query($this->linkbd, $sql)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);

            if (empty($rows)) {
                return [];
            }

            $articulos = [];

            foreach ($rows as $item) {
                $nombre = ucfirst(mb_strtolower($item['descripcion'], 'UTF-8'));
                $this->strCodigoCentro = "01";
                $this->strCodigoGrupo = substr($item['cod_articulo'],0,4);
                $debito = ((($__q = mysqli_query(
                    $this->linkbd,
                    "SELECT t2.cuenta, MAX(t2.fechainicial) as fecha
                    FROM conceptoscontables_det t2
                    INNER JOIN almgrupoinv t1
                    ON t1.concepent = t2.codigo
                    WHERE t1.codigo ='$this->strCodigoGrupo' AND t2.cc = '$this->strCodigoCentro'
                    AND t2.debito = 'S' AND t2.modulo = '5' AND t2.tipo='AE'"
                )) && ($__r = $__q->fetch_assoc())) ? ($__r['cuenta'] ?? null) : null);

                $articulos[] = [
                    "codigo"        => $item['cod_articulo'],
                    "codunspsc"     => "",
                    "nombre"        => $nombre,
                    "unidad"        => $item['unidad'],
                    "cantidad"      => $item['cantidad'],
                    "valor"         => $item['valor_unitario'],
                    "total"         => $item['valor_total'],
                    "marca"         => "",
                    "modelo"        => "",
                    "serie"         => "",
                    "obj_bodega"    => ["id" => '01', "text" => "BODEGA GENERAL"],
                    "obj_centro"    => ["id" => '01', "text" => "ADMINISTRACION CENTRAL"],
                    "bodega"        => "01",
                    "centro"        => "01",
                    "credito"       => $credito,
                    "debito"        => $debito,
                ];
            }
            return $articulos;
        }
    }
?>
