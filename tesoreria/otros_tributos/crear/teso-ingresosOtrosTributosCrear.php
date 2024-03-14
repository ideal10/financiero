<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    session_start();
    if($_POST){
        $obj = new Articulo();
        if($_POST['action']=="search"){
            $obj->search($_POST['search']);
        }else if($_POST['action']=="get"){
            $obj->getData();
        }else if($_POST['action'] =="getDebt"){
            $obj->getDebt($_POST['id'],$_POST['centro']);
        }else if($_POST['action'] == "save"){
            $obj->save($_POST['entrada']);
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
            $this->strVigencia = vigencia_usuarios($_SESSION['cedulausu']);
        }
        public function search(string $search){
            if(!empty($_SESSION)){
                $request['modal_cuentas'] = $this->selectCuentas($search);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $request['consecutivo'] = $this->selectConsecutivo();
                $request['conceptos'] = $this->selectConceptos();
                $request['modal_cuentas'] = $this->selectCuentas($_POST['search']);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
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
                        $strFecha = date_format(date_create($arrDate[2]."-".$arrDate[1]."-".$arrDate[0]),"Y-m-d");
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
                        $strTercero = $this->selectTercero();
                        $totalArticulos = count($arrDetalle);
                        $intConsecEntrada = 0;
                        if(isset($arrRegistro['entrada_consec'])){
                            $intConsecEntrada = $arrRegistro['entrada_consec'];
                        }
                        $validarBloqueo = $this->validBloqueo($strFecha,$strTercero);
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
                                            $intMov == 1 ? $arrDetalle[$i]['valor'] : 0,
                                            $intMov == 1 ? 0 : $arrDetalle[$i]['valor'],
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
                                            $intMov == 1 ? 0 : $arrDetalle[$i]['valor'],
                                            $intMov == 1 ? $arrDetalle[$i]['valor'] : 0,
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
        public function selectArticulos(){
            $perPage = 200;
            $totalRows = intval(mysqli_query($this->linkbd,
                "SELECT count(*) as total
                FROM almarticulos")->fetch_assoc()['total']);
            $totalPages = $totalRows > 0 ? ceil($totalRows/$perPage) : 1;

            $sql = "SELECT nombre, codunspsc, CONCAT(grupoinven,codigo) as codigo_articulo
            FROM almarticulos WHERE nombre !='' ORDER BY length(codigo),codigo DESC LIMIT 0, $perPage";
            $articulos = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $totalArticulos = count($articulos);
            for ($i=0; $i < $totalArticulos; $i++) {
                $strArticuloCod = $articulos[$i]['codigo_articulo'];
                $articulos[$i]['unidad'] = mysqli_query(
                    $this->linkbd,
                    "SELECT unidad FROM almarticulos_det WHERE articulo = '$strArticuloCod'"
                )->fetch_assoc()['unidad'];
            }
            $arrData = array("articulos"=>$articulos,"resultados"=>$totalRows,"paginas"=>$totalPages);
            return $arrData;
        }
        public function selectRegistros(){
            $arrRegistros = [];
            $requestRD = mysqli_fetch_all(mysqli_query(
                $this->linkbd,
                "SELECT idrp, SUM(valor) as total, vigencia,cuenta_debito as credito, LEFT(productoservicio, 1) as tipo_producto
                FROM ccpetdc_detalle
                WHERE vigencia='$this->strVigencia' AND LEFT(productoservicio, 1) <= 4 AND destino_compra='01' GROUP BY idrp"),MYSQLI_ASSOC
            );
            $totalResult = count($requestRD);

            for ($i=0; $i < $totalResult ; $i++) {
                $idRp = $requestRD[$i]['idrp'];
                $strVigencia = $requestRD[$i]['vigencia'];
                $totalRp = 0;
                $requestInve = mysqli_fetch_all(mysqli_query($this->linkbd,
                "SELECT consec, tiporeg FROM almginventario
                WHERE codmov = '".$idRp."' AND fecha LIKE '%".$strVigencia."%' AND tipomov = '1'")
                ,MYSQLI_ASSOC);
                $totalInve = count($requestInve);
                for ($j=0; $j < $totalInve ; $j++) {
                    $intConsecutivo = $requestInve[$j]['consec'];
                    $intTipoRegistro = $requestInve[$j]['tiporeg'];
                    $totalRp+= mysqli_query($this->linkbd,
                        "SELECT SUM(valortotal) as total
                        FROM almginventario_det
                        WHERE codigo = '$intConsecutivo' AND tipomov = '1' AND tiporeg = '$intTipoRegistro' GROUP BY codigo, tiporeg"
                    )->fetch_assoc()['total'];
                }
                if($totalRp < $requestRD[$i]['total']){
                    $registro = mysqli_query($this->linkbd,
                    "SELECT DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,detalle,valor,consvigencia
                    FROM ccpetrp
                    WHERE consvigencia='$idRp' and vigencia='$this->strVigencia'")->fetch_assoc();
                    $registro['credito'] = $requestRD[$i]['credito'];
                    $registro['saldo'] =$registro['valor'] - mysqli_query(
                        $this->linkbd,
                        "SELECT sum(valortotal) as total FROM `almginventario` WHERE estado = 'S' AND codmov = '$idRp' AND tipomov = '1' AND tiporeg ='01'"
                    )->fetch_assoc()['total'];
                    array_push($arrRegistros,$registro);
                }
            }
            return $arrRegistros;
        }
        public function selectDocumentos(){
            $sql = "SELECT * ,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha FROM almginventario WHERE tipomov = 1 AND tiporeg ='01' AND estado='S' ORDER BY consec DESC";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            if(count($request)){
                $totalDocs = count($request);
                for ($i=0; $i < $totalDocs ; $i++) {
                    $idCodigo = $request[$i]['consec'];
                    $sqlAr = "SELECT *,unspsc as codunspsc,
                    codart as codigo,valorunit as valor,
                    valortotal as total, codcuentacre as credito,
                    cc as centro, concepto as debito, cantidad_entrada as cantidad
                    FROM almginventario_det WHERE tipomov = 1 AND tiporeg='01' AND codigo = $idCodigo ORDER BY id_det DESC";
                    $articulos = mysqli_fetch_all(mysqli_query($this->linkbd,$sqlAr),MYSQLI_ASSOC);
                    $totalArt = count($articulos);
                    for ($j=0; $j < $totalArt ; $j++) {
                        $idBodega = $articulos[$j]['bodega'];
                        $idCentro = $articulos[$j]['centro'];
                        $idArticulo = $articulos[$j]['codart'];
                        $articulos[$j]['bodega_nombre'] = mysqli_query($this->linkbd,"SELECT nombre FROM almbodegas WHERE id_cc='$idBodega'")->fetch_assoc()['nombre'];
                        $articulos[$j]['cc_nombre'] = mysqli_query($this->linkbd,"SELECT nombre FROM centrocosto WHERE id_cc='$idCentro'")->fetch_assoc()['nombre'];
                        $articulos[$j]['nombre'] = mysqli_query($this->linkbd,"SELECT nombre FROM almarticulos WHERE CONCAT(grupoinven,codigo) = '$idArticulo'")->fetch_assoc()['nombre'];
                        $articulos[$j]['isSelected'] = true;
                    }
                    $request[$i]['articulos'] = $articulos;
                }
            }
            return $request;
        }

        public function selectConsecutivo(){
            $sql = "SELECT MAX(CAST(codigo AS INT)) as codigo FROM tesoingresos WHERE codigo NOT REGEXP '^[a-z]' ORDER BY codigo DESC";
            $request = mysqli_query($this->linkbd,$sql,MYSQLI_ASSOC)->fetch_assoc()['codigo']+1;
            return $request;
        }
        public function selectConceptos(){
            $sql = "SELECT codigo,nombre,tipo FROM conceptoscontables WHERE modulo='4' AND tipo='C' ORDER BY codigo";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectCuentas($search){
            $sql = "SELECT codigo, nombre, tipo, nivel
            FROM cuentasingresosccpetseleccionadas
            WHERE nombre like '$search%' OR codigo like '$search%'";
            $request['data'] = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $request['results'] = mysqli_query(
                $this->linkbd,
                "SELECT count(*) as total
                FROM cuentasingresosccpetseleccionadas
                WHERE nombre like '$search%' OR codigo like '$search%'")->fetch_assoc()['total'];
            return $request;
        }
    }
?>
