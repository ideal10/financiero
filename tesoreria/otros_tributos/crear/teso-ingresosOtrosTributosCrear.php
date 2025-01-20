<?php
    date_default_timezone_set("America/Bogota");
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    session_start();
    if($_POST){
        $obj = new Articulo();
        if($_POST['action']=="search"){
            $obj->search($_POST['search']);
        }else if($_POST['action']=="get"){
            $obj->getData();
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
        public function getData(){
            if(!empty($_SESSION)){
                $request['consecutivo'] = $this->selectConsecutivo();
                $request['conceptos'] = $this->selectConceptos();
                $request['modal_cuentas'] = $this->selectCuentas($_POST['search']);
                $request['modal_servicios'] = $this->selectServicios($_POST['search']);
                $request['modal_bienes'] = $this->selectBienes($_POST['search']);
                $request['modal_cuin'] = $this->selectCuin($_POST['search']);
                $request['modal_fuente'] = $this->selectFuentes($_POST['search']);
                $request['secciones']=$this->selectSeccionesPresupuestales();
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
                    $request = $this->insertTesoIngreso($arrCabecera);
                    if(is_numeric($request) && $request > 0){
                        $this->insertTesoPrecio($arrCabecera['codigo'],$arrCabecera['precio']);
                        $request = $this->insertTesoIngresoDet($arrCabecera,$arrDetalle);
                        if(is_numeric($request) && $request > 0){
                            if($arrCabecera['is_presupuesto'] == 2 && $arrCabecera['terceros']==2){
                                $request = $this->insertTesoFuentes($arrCabecera,$arrDetalle);
                                if(is_numeric($request) && $request > 0){
                                    $arrResponse = array("status"=>true,"msg"=>"Datos guardados");
                                }else{
                                    $arrResponse = array("status"=>false,"msg"=>"Error en fuentes");
                                }
                            }else{
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados");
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
            $clasificador ="";
            $cuenta = "";
            if($cabecera['terceros'] == 2){
                $cuenta= $detalle['cuenta'];
                $clasificador = $detalle['clasificador'];
            }
            if($cabecera['tipo']=="C"){
                $cuentas = $detalle['cuentas'];
                $totalCuentas = count($cuentas);
                for ($i=0; $i < $totalCuentas ; $i++) {
                    $idConcepto = $cuentas[$i]['id_concepto'];
                    $tipoConcepto = $cuentas[$i]['tipo_concepto'];
                    $porcentaje = $cuentas[$i]['porcentaje'];
                    $nroCuenta = $cuentas[$i]['cuenta'];
                    $clasificador = $cuentas[$i]['cuenta_clasificadora'];
                    $fuente = $cuentas[$i]['fuente'];
                    $seccion = $cuentas[$i]['seccion'];
                    $sql="INSERT INTO tesoingresos_det (codigo,concepto,modulo,tipoconce,porcentaje,cuentapres,cuenta_clasificadora,estado,fuente,seccion)
                    VALUES (
                        '$cabecera[codigo]',
                        '$idConcepto',
                        '4',
                        '$tipoConcepto',
                        '$porcentaje',
                        '$nroCuenta',
                        '$clasificador',
                        'S',
                        '$fuente',
                        '$seccion')";
                    $request = intval(mysqli_query($this->linkbd,$sql));
                }
            }else{
                $sql="INSERT INTO tesoingresos_det (codigo,concepto,modulo,tipoconce,porcentaje,cuentapres,cuenta_clasificadora,estado)
                VALUES ('$cabecera[codigo]','$detalle[concepto]','4', '$detalle[tipo_concepto]', '$detalle[porcentaje]','$cuenta','$clasificador','S')";
                $request = intval(mysqli_query($this->linkbd,$sql));
            }
            return $request;
        }
        public function insertTesoIngreso($arrCabecera){
            insertAuditoria("teso_auditoria","teso_funciones_id",1,"Crear",$arrCabecera['codigo']);
            $sql = "INSERT INTO tesoingresos (codigo,nombre,tipo,estado,terceros,tipoIngreso,gravado,is_tercero,is_cuenta)
                VALUES('$arrCabecera[codigo]',
                    '$arrCabecera[nombre]',
                    '$arrCabecera[tipo]',
                    'S',
                    '$arrCabecera[destino]',
                    '$arrCabecera[tipo_ingreso]',
                    '$arrCabecera[contabilizar]',
                    $arrCabecera[terceros],
                    '$arrCabecera[is_presupuesto]'
                )
            ";
            $request = intval(mysqli_query($this->linkbd,$sql));
            return $request;
        }
        public function selectSeccionesPresupuestales(){
            $sql = "SELECT id_seccion_presupuestal as codigo, nombre FROM pptoseccion_presupuestal WHERE estado='S'";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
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
        public function selectClasificador($cuenta){
            $sql = "SELECT clasificadores FROM ccpetprogramarclasificadores WHERE cuenta = '$cuenta'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc()['clasificadores'];
            echo json_encode($request,JSON_UNESCAPED_UNICODE);
            die();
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
