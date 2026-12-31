<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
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
            \Modules\Almacen\Inventario\Corte::detenerEscritura();
            $obj->save($_POST['entrada']);
        }else if($_POST['action'] == "registros"){
            echo json_encode($obj->selectRegistros($_POST['vigencia']),JSON_UNESCAPED_UNICODE);
        } else if($_POST['action'] == "getArticulosContrato") {
            $obj->articulosEnRegistroContrato();
        }
    }

    class Articulo{
        private $linkbd;
        /** @var \Modules\Contabilidad\Comprobante\ComprobanteKey the voucher insertComprobante() opened */
        private $voucherKey;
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
                    $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
                    $strArticuloCod = $request['codigo_articulo'];

                    $request['unidad'] = (($legacyQueryResult = mysqli_query(
                        $this->linkbd,
                        "SELECT unidad FROM almarticulos_det WHERE articulo = '$strArticuloCod'"
                    )) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['unidad'];
                    $arrResponse = ["status"=>true,"data"=>$request];
                }else{
                    $sql = "SELECT nombre, CONCAT(grupoinven,codigo) as codigo_articulo
                    FROM almarticulos
                    WHERE nombre like '$search%' OR CONCAT(grupoinven,codigo) like '$search%'
                    ORDER BY length(codigo),codigo DESC LIMIT $startRows, $perPage";
                    $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
                    $totalArticulos = count($request);
                    for ($i=0; $i < $totalArticulos; $i++) {
                        $strArticuloCod = $request[$i]['codigo_articulo'];
                        $request[$i]['unidad'] = (($legacyQueryResult = mysqli_query(
                            $this->linkbd,
                            "SELECT unidad FROM almarticulos_det WHERE articulo = '$strArticuloCod'"
                        )) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['unidad'];
                    }
                    $totalRows = intval((($legacyQueryResult = mysqli_query($this->linkbd,
                        "SELECT count(*) as total
                        FROM almarticulos
                        WHERE nombre like '$search%' OR CONCAT(grupoinven,codigo) like '$search%' ")) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['total']);

                    $totalPages = $totalRows > 0 ? ceil($totalRows/$perPage) : 1;
                    $arrResponse = ["status"=>true,"data"=>$request,"total"=>$totalRows,"total_pages"=>$totalPages];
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
            $request = (($legacyQueryResult = mysqli_query(
                $this->linkbd,
                "SELECT t2.cuenta, MAX(t2.fechainicial) as fecha
                FROM conceptoscontables_det t2
                INNER JOIN almgrupoinv t1
                ON t1.concepent = t2.codigo
                WHERE t1.codigo ='$this->strCodigoGrupo' AND t2.cc = '$this->strCodigoCentro'
                AND t2.debito = 'S' AND t2.modulo = '5' AND t2.tipo='AE'"
            )) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['cuenta'];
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
                    $arrResponse = ['status' => true, 'data' => $articulos];
                } else {
                    $arrResponse = ['status' => false];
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
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                }else{
                    $arrCabecera = $arrData['cabecera'];
                    $arrDetalle = $arrData['detalle'];
                    $arrRegistro = $arrCabecera['registro'];
                    if(empty($arrRegistro['idrp']) || empty($arrRegistro['centro'])
                    || empty($arrRegistro['bodega']) || empty($arrRegistro['total'])){
                        $arrResponse = ["status"=>false,"msg"=>"Error de información registro."];
                    }else if(empty($arrCabecera['consecutivo']) || empty($arrCabecera['fecha'])
                    || empty($arrCabecera['descripcion'])){
                        $arrResponse = ["status"=>false,"msg"=>"Error de cabecera."];
                    }else if(empty($arrDetalle)){
                        $arrResponse = ["status"=>false,"msg"=>"Error de artículos."];
                    }else{
                        /**********CABECERA***********/
                        $arrDate = explode("/",$arrCabecera['fecha']);
                        $strFecha = ($legacyDate = date_create($arrDate[2]."-".$arrDate[1]."-".$arrDate[0])) instanceof \DateTimeInterface ? date_format($legacyDate,"Y-m-d") : false;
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
                        $totalArticulos = count(is_countable($arrDetalle) ? $arrDetalle : (array) $arrDetalle);
                        $intConsecEntrada = 0;
                        if(isset($arrRegistro['entrada_consec'])){
                            $intConsecEntrada = $arrRegistro['entrada_consec'];
                        }
                        $validarBloqueo = $this->validBloqueo($strFecha,$strUsuario);
                        if($validarBloqueo >= 1){
                            /* The entry and its voucher (through VoucherStore) are written in one transaction. */
                            $this->linkbd->begin_transaction();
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
                                    $resultadoComprobante = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveForUser($this->voucherKey, $this->linkbd, (string) $strUsuario);
                                    if(!$resultadoComprobante['status']){
                                        $this->linkbd->rollback();
                                        $arrResponse = ["status"=>false,"msg"=>$resultadoComprobante['msg']];
                                    }else if($intMov == 1){
                                        $this->linkbd->commit();
                                        $arrResponse = ["status"=>true,"status_comp"=>true,"msg"=>"Datos guardados correctamente"];
                                    }else{
                                        $this->linkbd->commit();
                                        $arrResponse = ["status"=>true,"status_comp"=>true,"msg"=>"Datos reversados correctamente"];
                                    }
                                }else{
                                    $this->linkbd->rollback();
                                    $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténtelo de nuevo."];
                                }
                            }else{
                                $this->linkbd->rollback();
                                $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténtelo de nuevo."];
                            }
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"Fecha bloqueada."];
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
            $request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['valor'];
            return $request;
        }
        public function selectArticulos(){
            $perPage = 200;
            $totalRows = intval((($legacyQueryResult = mysqli_query($this->linkbd,
                "SELECT count(*) as total
                FROM almarticulos")) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['total']);
            $totalPages = $totalRows > 0 ? ceil($totalRows/$perPage) : 1;

            $sql = "SELECT nombre, codunspsc, CONCAT(grupoinven,codigo) as codigo_articulo
            FROM almarticulos WHERE nombre !='' ORDER BY length(codigo),codigo DESC LIMIT 0, $perPage";
            $articulos = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            $totalArticulos = count($articulos);
            for ($i=0; $i < $totalArticulos; $i++) {
                $strArticuloCod = $articulos[$i]['codigo_articulo'];
                $articulos[$i]['unidad'] = (($legacyQueryResult = mysqli_query(
                    $this->linkbd,
                    "SELECT unidad FROM almarticulos_det WHERE articulo = '$strArticuloCod'"
                )) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['unidad'];
            }
            $arrData = ["articulos"=>$articulos,"resultados"=>$totalRows,"paginas"=>$totalPages];
            return $arrData;
        }
        public function selectRegistros($vigencia=""){

            if($vigencia!=""){
                $this->strVigencia = $vigencia;
            }

            $arrRegistros = [];
            $requestRD = ($legacyQueryResult = mysqli_query(
                $this->linkbd,
                "SELECT idrp, SUM(valor) as total, vigencia,cuenta_debito as credito
                FROM ccpetdc_detalle
                WHERE vigencia='$this->strVigencia' AND destino_compra='01' GROUP BY idrp")) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC
            ) : [];
            $totalResult = count($requestRD);

            for ($i=0; $i < $totalResult ; $i++) {
                $idRp = $requestRD[$i]['idrp'];
                $strVigencia = $requestRD[$i]['vigencia'];
                $totalRp = 0;
                $requestInve = ($legacyQueryResult = mysqli_query($this->linkbd,
                "SELECT consec, tiporeg FROM almginventario
                WHERE codmov = '".$idRp."' AND fecha LIKE '%".$strVigencia."%' AND tipomov = '1' AND estado = 'S'")) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult
                ,MYSQLI_ASSOC) : [];
                $totalInve = count($requestInve);
                for ($j=0; $j < $totalInve ; $j++) {
                    $intConsecutivo = $requestInve[$j]['consec'];
                    $intTipoRegistro = $requestInve[$j]['tiporeg'];
                    $totalRp+= (($legacyQueryResult = mysqli_query($this->linkbd,
                        "SELECT SUM(valortotal) as total
                        FROM almginventario_det
                        WHERE codigo = '$intConsecutivo' AND tipomov = '1' AND tiporeg = '$intTipoRegistro' GROUP BY codigo, tiporeg"
                    )) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['total'];
                }
                if($totalRp < $requestRD[$i]['total']){
                    $registro = ($legacyQueryResult = mysqli_query($this->linkbd,
                    "SELECT DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,detalle,valor,consvigencia, idcdp AS codigo_cdp
                    FROM ccpetrp
                    WHERE consvigencia='$idRp' and vigencia='$this->strVigencia'")) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
                    $registro['credito'] = $requestRD[$i]['credito'];
                    $registro['saldo'] =$requestRD[$i]['total'] - (($legacyQueryResult = mysqli_query(
                        $this->linkbd,
                        "SELECT sum(valortotal) as total FROM `almginventario` WHERE estado = 'S' AND codmov = '$idRp' AND tipomov = '1' AND tiporeg ='01' AND vigenciadoc = '$strVigencia'"
                    )) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['total'];
                    array_push($arrRegistros,$registro);
                }
            }
            return $arrRegistros;
        }
        public function selectDocumentos(){
            $sql = "SELECT * ,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha FROM almginventario WHERE tipomov = 1 AND tiporeg ='01' AND estado='S' ORDER BY consec DESC";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            if(count($request)){
                $totalDocs = count($request);
                for ($i=0; $i < $totalDocs ; $i++) {
                    $idCodigo = $request[$i]['consec'];
                    $sqlAr = "SELECT *,unspsc as codunspsc,
                    codart as codigo,valorunit as valor,
                    valortotal as total, codcuentacre as credito,
                    cc as centro, concepto as debito, cantidad_entrada as cantidad
                    FROM almginventario_det WHERE tipomov = 1 AND tiporeg='01' AND codigo = $idCodigo ORDER BY id_det DESC";
                    $articulos = ($legacyQueryResult = mysqli_query($this->linkbd,$sqlAr)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
                    $totalArt = count($articulos);
                    for ($j=0; $j < $totalArt ; $j++) {
                        $idBodega = $articulos[$j]['bodega'];
                        $idCentro = $articulos[$j]['centro'];
                        $idArticulo = $articulos[$j]['codart'];
                        $articulos[$j]['bodega_nombre'] = (($legacyQueryResult = mysqli_query($this->linkbd,"SELECT nombre FROM almbodegas WHERE id_cc='$idBodega'")) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['nombre'];
                        $articulos[$j]['cc_nombre'] = (($legacyQueryResult = mysqli_query($this->linkbd,"SELECT nombre FROM centrocosto WHERE id_cc='$idCentro'")) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['nombre'];
                        $articulos[$j]['nombre'] = (($legacyQueryResult = mysqli_query($this->linkbd,"SELECT nombre FROM almarticulos WHERE CONCAT(grupoinven,codigo) = '$idArticulo'")) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['nombre'];
                        $articulos[$j]['isSelected'] = true;
                    }
                    $request[$i]['articulos'] = $articulos;
                }
            }
            return $request;
        }
        public function selectBodegas(){
            $sql = "SELECT * FROM almbodegas WHERE estado='S' ORDER BY id_cc";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql )) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            return $request;
        }
        public function selectCentros(){
            $sql = "SELECT * FROM centrocosto WHERE estado='S' ORDER BY id_cc";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            return $request;
        }
        public function selectTercero($vigencia, $rp){
            $sql = "SELECT tercero FROM ccpetrp WHERE vigencia = '$vigencia' AND consvigencia = $rp";
            $request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['tercero'];
            return $request;
        }
        public function selectRevConsecutivo(){
            $sql = "SELECT consec FROM almginventario WHERE tipomov='3' AND tiporeg='01'
            ORDER BY consec DESC";
            $request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['consec']+1;
            return $request;
        }
        public function selectConsecutivo(){
            $sql = "SELECT consec FROM almginventario
            WHERE tipomov='1'
            AND tiporeg='01'
            ORDER BY consec DESC";
            $request = (($legacyQueryResult = mysqli_query($this->linkbd,
                $sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['consec']+1;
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
        /**
         * Opens the entry's voucher: insertCompDetalleDeb() and
         * insertCompDetalleCred() add its lines and save() writes it through
         * VoucherStore.
         */
        public function insertComprobante($intConsecutivo,$intTipoComprobante,$strFecha,$strDescripcion,$intTotalUsado,$intEstado,$intConsecEntrada){
            $this->voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $intTipoComprobante, (int) $intConsecutivo);
            \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($this->voucherKey, (string) $strFecha, (string) $strDescripcion);
            return 1;
        }
        public function insertCompDetalleDeb($idComprobante,$cuenta,$tercero,$centro,$detalle,
        $valorDeb,$valorCre,$estado,$vigencia,$tipoComp,$numeroTipo,$codigo,$cantidad,$bodega){
            return $this->addCompDetalle($cuenta,$tercero,$centro,$detalle,$valorDeb,$valorCre,$codigo,$cantidad,$bodega);
        }
        public function insertCompDetalleCred($idComprobante,$cuenta,$tercero,$centro,$detalle,
        $valorDeb,$valorCre,$estado,$vigencia,$tipoComp,$numeroTipo,$codigo,$cantidad,$bodega){
            return $this->addCompDetalle($cuenta,$tercero,$centro,$detalle,$valorDeb,$valorCre,$codigo,$cantidad,$bodega);
        }
        private function addCompDetalle($cuenta,$tercero,$centro,$detalle,$valorDeb,$valorCre,$codigo,$cantidad,$bodega){
            \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($this->voucherKey)->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                (string) $cuenta,
                (string) $tercero,
                (string) $centro,
                (string) $detalle,
                (float) $valorDeb,
                (float) $valorCre,
                ['asset_number' => (float) $codigo, 'quantity' => (float) $cantidad, 'warehouse_location' => (string) $bodega]
            ));
            return true;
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

            $result = ($legacyQueryResult = mysqli_query($this->linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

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
                    AND vigencia = '$vigencia'
                    AND LENGTH(cod_articulo) = 9
            ";

            $rows = ($legacyQueryResult = mysqli_query($this->linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

            if (empty($rows)) {
                return [];
            }

            $articulos = [];

            foreach ($rows as $item) {
                $nombre = ucfirst(mb_strtolower($item['descripcion'], 'UTF-8'));
                $this->strCodigoCentro = "01";
                $this->strCodigoGrupo = substr($item['cod_articulo'],0,4);
                $debito = (($legacyQueryResult = mysqli_query(
                    $this->linkbd,
                    "SELECT t2.cuenta, MAX(t2.fechainicial) as fecha
                    FROM conceptoscontables_det t2
                    INNER JOIN almgrupoinv t1
                    ON t1.concepent = t2.codigo
                    WHERE t1.codigo ='$this->strCodigoGrupo' AND t2.cc = '$this->strCodigoCentro'
                    AND t2.debito = 'S' AND t2.modulo = '5' AND t2.tipo='AE'"
                )) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['cuenta'];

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
