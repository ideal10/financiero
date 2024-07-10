<?php
    date_default_timezone_set("America/Bogota");
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    session_start();
    //dep($_POST);exit;
    if($_POST){
        $obj = new Articulo();
        if($_POST['action']=="search"){
            $obj->search($_POST['search']);
        }else if($_POST['action']=="get"){
            $obj->getData($_POST['codigo']);
        }else if($_POST['action'] =="clasificador"){
            $obj->selectClasificador($_POST['cuenta']);
        }else if($_POST['action'] == "save"){
            $obj->save($_POST['data']);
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
                $request['modal_servicios'] = $this->selectServicios($search);
                $request['modal_bienes'] = $this->selectBienes($search);
                $request['modal_cuin'] = $this->selectCuin($search);
                $request['modal_fuente'] = $this->selectFuentes($search);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData($codigo){
            if(!empty($_SESSION)){
                $arrIngreso = $this->selectIngreso($codigo);
                if(!empty($arrIngreso)){
                    $arrIngreso['fuentes'] = $arrIngreso['is_tercero'] == 2 && $arrIngreso['is_cuenta'] == 2 ? $this->selectIngresoFuentes($codigo) : [];

                    if($arrIngreso['tipo'] == "S"){
                        $arrDetalles = $this->selectIngresoDet($codigo,$arrIngreso['terceros']);
                        if($arrIngreso['is_tercero'] == 2 && $arrIngreso['is_cuenta'] == 2){
                            $cuenta = $arrDetalles['cuentapres'];
                            $clasificador = $this->selectClasificador($cuenta,true);
                            if($clasificador != ""){
                                $cuentaClasificadora = $arrDetalles['cuenta_clasificadora'];
                                $nombreClasificador = $this->selectNombreClasificador($clasificador,$cuentaClasificadora);
                                $arrDetalles['nombre_clasificadora'] =$nombreClasificador;
                            }
                            $arrIngreso['clasificador'] = $clasificador;
                        }
                        $arrDetalles['concepto'] = $this->selectConcepto($arrDetalles['concepto']);

                    }

                    if($arrIngreso['tipo']=="C"){
                        $arrDetalles = $this->selectIngresoDet($codigo,$arrIngreso['terceros'],true);
                        $rows = count($arrDetalles);
                        for ($i=0; $i < $rows ; $i++) {
                            if($arrIngreso['terceros'] == ""){
                                $cuenta = $arrDetalles[$i]['cuentapres'];
                                $clasificador = $this->selectClasificador($cuenta,true);
                                if($clasificador != ""){
                                    $cuentaClasificadora = $arrDetalles[$i]['cuenta_clasificadora'];
                                    $nombreClasificador = $this->selectNombreClasificador($clasificador,$cuentaClasificadora);
                                    $arrDetalles[$i]['nombre_clasificadora'] =$nombreClasificador;
                                }
                            }
                            $arrDetalles[$i]['cuenta'] = $arrDetalles[$i]['cuentapres'];
                            $arrDetalles[$i]['nombre_cuenta'] = $arrDetalles[$i]['nombre'];
                            $arrDetalles[$i]['id_concepto'] = $arrDetalles[$i]['concepto'];
                            $arrDetalles[$i]['tipo_concepto'] = $arrDetalles[$i]['tipoconce'];
                            $arrDetalles[$i]['concepto'] = $this->selectConcepto($arrDetalles[$i]['concepto']);
                        }
                    }
                    $arrIngreso['precio'] = $this->selectPrecio($codigo);
                    $arrIngreso['detalles'] = $arrDetalles;

                    $request['ingreso'] = $arrIngreso;
                    $request['consecutivo'] = $this->selectConsecutivo();
                    $request['conceptos'] = $this->selectConceptos();
                    $request['modal_cuentas'] = $this->selectCuentas($_POST['search']);
                    $request['modal_servicios'] = $this->selectServicios($_POST['search']);
                    $request['modal_bienes'] = $this->selectBienes($_POST['search']);
                    $request['modal_cuin'] = $this->selectCuin($_POST['search']);
                    $request['modal_fuente'] = $this->selectFuentes($_POST['search']);
                    $request['consecutivos'] = $this->selectConsecutivos();
                    $request['status']=true;
                }else{
                    $data = $this->selectConsecutivos();
                    $request['status']=false;
                    $request['consecutivo'] = $data[count($data)-1]['id'];
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save($data){
            if(!empty($_SESSION)){
                $arrData = json_decode($data,true);
                if(empty($arrData['cabecera']) || empty($arrData['detalle'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $arrCabecera = $arrData['cabecera'];
                    $arrDetalle = $arrData['detalle'];
                    $request = $this->updateTesoIngreso($arrCabecera);
                    if(is_numeric($request) && $request > 0){
                        $this->insertTesoPrecio($arrCabecera['codigo'],$arrCabecera['precio']);
                        $request = $this->insertTesoIngresoDet($arrCabecera,$arrDetalle);
                        if(is_numeric($request) && $request > 0){
                            if($arrCabecera['terceros'] == 2 && $arrCabecera['is_presupuesto'] == 2){
                                $request = $this->insertTesoFuentes($arrCabecera,$arrDetalle);
                                if(is_numeric($request) && $request > 0){
                                    $arrResponse = array("status"=>true,"msg"=>"Datos actualizados");
                                }else{
                                    $arrResponse = array("status"=>false,"msg"=>"Error en fuentes");
                                }
                            }else{
                                $arrResponse = array("status"=>true,"msg"=>"Datos actualizados");
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"Error en ingreso detalle");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Error en ingreso cabecera");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        /*****************Métodos modelo********************* */
        public function selectNombreClasificador($clasificador,$codigo){
            $sql ="";
            if($clasificador == 1){
                $sql  = "SELECT nombre FROM ccpet_cuin WHERE codigo_cuin = '$codigo'";
            }else if($clasificador == 2){
                $sql="SELECT titulo as nombre FROM ccpetbienestransportables WHERE grupo = '$codigo'";

            }else if($clasificador == 3){
                $sql="SELECT titulo as nombre FROM ccpetservicios WHERE grupo = '$codigo'";
            }
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['nombre'];
            return $request;
        }
        public function selectIngreso($codigo){
            $sql = "SELECT codigo,nombre,tipo,terceros,tipoIngreso,gravado,is_tercero,is_cuenta FROM tesoingresos WHERE codigo = '$codigo'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            return $request;
        }
        public function selectPrecio($codigo){
            $sql ="SELECT precio FROM tesoingresos_precios WHERE estado='S' AND ingreso='$codigo'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['precio'];
            return $request;
        }
        public function selectIngresoDet($codigo,$terceros,$flag=false){
            if($terceros !=""){
                $sql="SELECT
                codigo,
                concepto,
                tipoconce,
                porcentaje,
                cuentapres,
                cuenta_clasificadora
                FROM tesoingresos_det
                WHERE codigo = '$codigo'";
            }else{
                $sql="SELECT
                d.codigo,
                d.concepto,
                d.tipoconce,
                d.porcentaje,
                d.cuentapres,
                d.cuenta_clasificadora,
                c.nombre
                FROM tesoingresos_det d
                LEFT JOIN cuentasingresosccpetseleccionadas c
                ON d.cuentapres = c.codigo
                WHERE d.codigo = '$codigo'";
            }
            if($flag){
                $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            }else{
                $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            }
            return $request;
        }
        public function selectIngresoFuentes($codigo){
            $sql = "SELECT f.fuente as codigo, c.nombre
            FROM tesoingresos_fuentes f
            INNER JOIN ccpet_fuentes_cuipo c
            ON c.codigo_fuente = f.fuente
            WHERE f.codigo = '$codigo' AND estado ='S'";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            return $request;
        }
        public function selectConcepto($codigo){
            $string = $codigo."-";
            $sql = "SELECT nombre FROM conceptoscontables WHERE modulo='4' AND tipo='C' AND codigo='$codigo'";
            $string .= mysqli_query($this->linkbd,$sql)->fetch_assoc()['nombre'];
            return $string;
        }
        public function insertTesoFuentes($cabecera,$detalle){
            $fuentes = $detalle['fuentes'];
            $totalFuentes = count($fuentes);
            $sql = "UPDATE tesoingresos_fuentes SET estado='N' WHERE codigo = '$cabecera[codigo]'";
			$request = mysqli_query($this->linkbd, $sql);
            for ($i=0; $i < $totalFuentes; $i++) {
                $codigo_fuente = $fuentes[$i]['codigo'];
                $sqlr = "INSERT INTO tesoingresos_fuentes (codigo, fuente, estado) VALUES ('$cabecera[codigo]', '$codigo_fuente', 'S')";
                $request = mysqli_query($this->linkbd, $sqlr);
            }
            return intval($request);
        }
        public function insertTesoPrecio($codigo,$precio){
            $fecha=date('Y-m-d h:i:s');
			//Desactiva cualquier precio antiguo con este mismo código
            $sqlr="UPDATE tesoingresos_precios SET estado='N' WHERE ingreso='$codigo'";
            $request = mysqli_query($this->linkbd, $sqlr);

            //Ingresa valores del nuevo precio con este código
            $sqlr="INSERT INTO tesoingresos_precios (ingreso,precio,fecha,estado) VALUES ('$codigo',$precio,'$fecha','S')";
            $request = mysqli_query($this->linkbd, $sqlr);
            return $request;
        }
        public function insertTesoIngresoDet($cabecera,$detalle){
            //dep($detalle);exit;
            $clasificador ="";
            $cuenta = "";
            mysqli_query($this->linkbd,"DELETE FROM tesoingresos_det WHERE codigo ='$cabecera[codigo]'");
            if($cabecera['terceros'] == 2){
                $clasificador = $detalle['clasificador'];
                $cuenta = $detalle['cuenta'];
            }
            if($cabecera['tipo']=="C"){
                $cuenta= $detalle['cuenta'];
                $cuentas = $detalle['cuentas'];
                $totalCuentas = count($cuentas);
                for ($i=0; $i < $totalCuentas ; $i++) {
                    $idConcepto = $cuentas[$i]['id_concepto'];
                    $tipoConcepto = $cuentas[$i]['tipo_concepto'];
                    $porcentaje = $cuentas[$i]['porcentaje'];
                    $nroCuenta = $cuentas[$i]['cuenta'];
                    $clasificador = $cuentas[$i]['cuenta_clasificadora'];
                    $sql="INSERT INTO tesoingresos_det (codigo,concepto,modulo,tipoconce,porcentaje,cuentapres,cuenta_clasificadora,estado)
                    VALUES (
                        '$cabecera[codigo]',
                        '$idConcepto',
                        '4',
                        '$tipoConcepto',
                        '$porcentaje',
                        '$nroCuenta',
                        '$clasificador','S')";
                    $request = intval(mysqli_query($this->linkbd,$sql));
                }
            }else{
                $sql="INSERT INTO tesoingresos_det (codigo,concepto,modulo,tipoconce,porcentaje,cuentapres,cuenta_clasificadora,estado)
                VALUES ('$cabecera[codigo]','$detalle[concepto]','4', '$detalle[tipo_concepto]', '$detalle[porcentaje]','$cuenta','$clasificador','S')";
                $request = intval(mysqli_query($this->linkbd,$sql));
            }
            return $request;
        }
        public function updateTesoIngreso($arrCabecera){
            insertAuditoria("teso_auditoria","teso_funciones_id",1,"Editar",$arrCabecera['codigo']);
            $sql = "UPDATE tesoingresos SET codigo='$arrCabecera[codigo]',
            nombre='$arrCabecera[nombre]',tipo='$arrCabecera[tipo]',estado='S',terceros='$arrCabecera[destino]',is_tercero=$arrCabecera[terceros],
            tipoIngreso='$arrCabecera[tipo_ingreso]',gravado='$arrCabecera[contabilizar]', is_cuenta='$arrCabecera[is_presupuesto]' WHERE codigo = '$arrCabecera[codigo]'";
            $request = intval(mysqli_query($this->linkbd,$sql));
            return $request;
        }
        public function selectServicios($search){
            $sql = "SELECT grupo as codigo, titulo as nombre
                    FROM ccpetservicios
                    WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 5 AND (grupo LIKE '$search%' OR titulo LIKE '%$search%')
                    ORDER BY grupo ASC"
            ;
            $request['data'] = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $request['results'] = mysqli_query(
                $this->linkbd,
                "SELECT count(*) as total
                FROM ccpetservicios
                WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 5 AND (grupo LIKE '$search%' OR titulo LIKE '%$search%')"
                )->fetch_assoc()['total'];
            return $request;

        }
        public function selectBienes($search){
            $sql = "SELECT grupo as codigo, titulo as nombre
                    FROM ccpetbienestransportables
                    WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 7 AND (grupo LIKE '$search%' OR titulo LIKE '%$search%')
                    ORDER BY grupo ASC"
            ;
            $request['data'] = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $request['results'] = mysqli_query(
                $this->linkbd,
                "SELECT count(*) as total
                FROM ccpetbienestransportables
                WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 7 AND (grupo LIKE '$search%' OR titulo LIKE '%$search%')"
                )->fetch_assoc()['total'];
            return $request;

        }
        public function selectFuentes($search){
            $sql="SELECT codigo_fuente as codigo, nombre
            FROM ccpet_fuentes_cuipo
            WHERE version = '1' AND
            (codigo_fuente LIKE '$search%' OR nombre LIKE '%$search%')
            ORDER BY codigo_fuente DESC";
            $request['data'] = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $request['results'] = mysqli_query(
                $this->linkbd,
                "SELECT count(*) as total
                FROM ccpet_fuentes_cuipo
                WHERE version = '1' AND
                (codigo_fuente LIKE '$search%' OR nombre LIKE '%$search%')"
                )->fetch_assoc()['total'];
            return $request;
        }
        public function selectCuin($search){
            $sql = "SELECT id_entidad,
            nit,
            nombre,
            sector,
            subsector,
            tipo,
            supra_regional,
            nivel_territorial,
            depto,municipio,
            consecutivo,
            codigo_cuin as codigo
            FROM ccpet_cuin
            WHERE version=(SELECT MAX(version) FROM ccpet_cuin) AND
            (nit LIKE '%$search%' OR codigo_cuin LIKE '$search%' OR nombre LIKE '%$search%') ORDER BY id"
            ;
            $request['data'] = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $request['results'] = mysqli_query(
                $this->linkbd,
                "SELECT count(*) as total
                FROM ccpet_cuin
                WHERE version=(SELECT MAX(version) FROM ccpet_cuin) AND
                (nit LIKE '%$search%' OR codigo_cuin LIKE '$search%' OR nombre LIKE '%$search%')"
                )->fetch_assoc()['total'];
            return $request;
        }
        public function selectClasificador($cuenta,$flag=false){
            $sql = "SELECT clasificadores FROM ccpetprogramarclasificadores WHERE cuenta = '$cuenta'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['clasificadores'];
            if($flag){
                return $request;
            }else{
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
                die();
            }
        }
        public function selectConsecutivo(){
            $sql = "SELECT MAX(CAST(codigo AS INT)) as codigo FROM tesoingresos WHERE codigo NOT REGEXP '^[a-z]' ORDER BY codigo DESC";
            $request = mysqli_query($this->linkbd,$sql,MYSQLI_ASSOC)->fetch_assoc()['codigo']+1;
            return $request;
        }
        public function selectConsecutivos(){
            $sql = "SELECT codigo as id FROM tesoingresos WHERE estado = 'S'";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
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
