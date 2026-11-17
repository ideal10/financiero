<?php
    require_once '../../comun.inc';
    require_once '../../funciones.inc';
    require_once '../../Librerias/core/Helpers.php';
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    Class ModelRetenciones{
        private $intId;
        private $linkbd;
        public function __construct(){
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function insertCabecera($intCodigo,$strNombre,$intRetencion,$strTipo,$strDestino,$isTerceros,$isIva,$isNomina,$strParticipacion){
            insertAuditoria("teso_auditoria","teso_funciones_id",2,"Crear",$intCodigo);
            $sql = "SELECT * FROM tesoretenciones WHERE nombre = '$strNombre'";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            if(empty($request)){
                $sql = "INSERT INTO tesoretenciones(codigo,nombre,tipo,estado,retencion,terceros,iva,destino,nomina,participacion)
                VALUES('$intCodigo','$strNombre','$strTipo','S','$intRetencion','$isTerceros','$isIva','$strDestino','$isNomina', '$strParticipacion')";
                mysqli_query($this->linkbd,$sql);
                $request = ["id"=>mysqli_insert_id($this->linkbd),"codigo"=>$this->selectConsecutivo()];
            }else{
                $request = "existe";
            }
            return $request;
        }
        public function updateCabecera($intCodigo,$strNombre,$intRetencion,$strTipo,$strDestino,$isTerceros,$isIva,$isNomina,$strParticipacion){
            insertAuditoria("teso_auditoria","teso_funciones_id",2,"Editar",$intCodigo);
            $sql = "UPDATE tesoretenciones SET nombre='$strNombre',tipo='$strTipo',estado='S',retencion = '$intRetencion',
            terceros='$isTerceros',iva='$isIva',destino='$strDestino',nomina='$isNomina',participacion='$strParticipacion'
            WHERE codigo = '$intCodigo'";

            mysqli_query($this->linkbd,$sql);
            return $intCodigo;
        }
        public function insertDetalle($intCodigo,$objDetalles,$objFuentes){
            mysqli_query($this->linkbd,"DELETE FROM tesoretenciones_det WHERE codigo = '$intCodigo'");
            mysqli_query($this->linkbd,"DELETE FROM tesoretenciones_det_presu WHERE codigo = '$intCodigo'");
            mysqli_query($this->linkbd,"DELETE FROM tesoretenciones_det_fuentes WHERE retencion_id = '$intCodigo'");
            $idRet = 0;
            foreach ($objFuentes as $obj) {
                $fuente = $obj->codigo;
                $sql = "INSERT INTO tesoretenciones_det_fuentes(retencion_id,fuente) VALUES('$intCodigo','$fuente')";
                mysqli_query($this->linkbd,$sql);
            }
            foreach ($objDetalles as $obj) {

                $causacion = $obj->causacion->codigo;
                $ingreso = $obj->ingreso->codigo;
                $sgr = $obj->sgr->codigo;
                $porcentaje = $obj->porcentaje;
                $destino = $obj->destino->tipo;
                $cuenta = $obj->cuenta->codigo;
                $cuentaClasificadora = $obj->cuenta_clasificadora->codigo;
                $fuente = $obj->fuente->codigo;
                $seccion = $obj->seccion->codigo;
                $codPresu = $this->selectConsecutivoPresu()+1;

                $causacion = $causacion == "" ? -1 : $causacion;
                $ingreso = $ingreso == "" ? -1 : $ingreso;
                $sgr = $sgr == "" ? -1 : $sgr;
                $sql = "INSERT INTO tesoretenciones_det(codigo,cod_presu,conceptocausa,conceptoingreso,modulo,tipoconce,porcentaje,estado,conceptosgr,destino)
                VALUES('$intCodigo','$codPresu','$causacion','$ingreso',4,'RE-RI',$porcentaje,'S','$sgr','$destino')";

                mysqli_query($this->linkbd,$sql);

                $idRet = mysqli_insert_id($this->linkbd);

                $sql = "INSERT INTO tesoretenciones_det_presu(id_retencion,codigo,cod_presu,cuentapres,cuenta_clasificadora,fuente,seccion)
                VALUES('$idRet','$intCodigo','$codPresu','$cuenta','$cuentaClasificadora','$fuente','$seccion')";
                mysqli_query($this->linkbd,$sql);
            }
            return $idRet;
        }
        public function selectConceptos(){
            $sql = "SELECT codigo,nombre,tipo FROM conceptoscontables WHERE modulo='4' AND (tipo = 'RE' OR tipo='SR' OR tipo ='RI' ) ORDER BY CAST(codigo AS UNSIGNED)";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];

            return $request;
        }
        public function selectCuentas(){
            $maxVersion = ultimaVersionIngresosCCPET();
            //$sql = "SELECT codigo, nombre, tipo FROM cuentasingresosccpet WHERE municipio = '1' AND version = '$maxVersion'";
            $sql = "SELECT
                    IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)) AS codigo,
                    IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar)) AS nombre,
                    t1.tipo
                FROM cuentasingresosccpet t1
                INNER JOIN cuentasingresosccpetseleccionadas t2 ON t1.codigo = t2.codigo
                WHERE t1.version = $maxVersion";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            return $request;
        }
        public function selectClasificadores(){
            $sql = "SELECT clasificadores,cuenta FROM ccpetprogramarclasificadores";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            return $request;
        }
        public function selectServicios(){
            $sql = "SELECT grupo as codigo, titulo as nombre FROM ccpetservicios
                    WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 5
                    ORDER BY grupo ASC";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            return $request;
        }
        public function selectBienes(){
            $sql = "SELECT grupo as codigo, titulo as nombre FROM ccpetbienestransportables
                    WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 7
                    ORDER BY grupo ASC";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            return $request;
        }
        public function selectCuin(){
            $sql = "SELECT nombre,codigo_cuin as codigo FROM ccpet_cuin WHERE version=(SELECT MAX(version) FROM ccpet_cuin) ORDER BY id";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            return $request;
        }
        public function selectConsecutivo(){
            $sql = "SELECT MAX(CAST(codigo AS INT)) as consecutivo FROM tesoretenciones";
            $request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['consecutivo'];
            return $request;
        }
        public function selectConsecutivos(){
            $sql = "SELECT codigo as id FROM tesoretenciones";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            return $request;
        }
        public function selectConsecutivoPresu(){
            $sql = "SELECT MAX(cod_presu) as consecutivo FROM tesoretenciones_det";
            $request = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['consecutivo'];
            return $request;
        }
        public function selectData(){
            $arrDestino = ['M'=>"Municipal","D"=>"Departamental","N"=>"Nacional",""=>"Otros"];
            $sql = "SELECT id,codigo,nombre,tipo,estado,destino FROM tesoretenciones ORDER BY CAST(codigo AS UNSIGNED) ASC";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $codigo = $request[$i]['codigo'];
                $sqlDet = "SELECT cuentapres,cuenta_clasificadora
                FROM tesoretenciones_det_presu WHERE codigo = '$codigo' ORDER BY id DESC";
                $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;
                $request[$i]['tipo']= $request[$i]['tipo'] == "S" ? "Simple" :"Compuesto";
                $request[$i]['destino'] = $arrDestino[$request[$i]['destino']];
                $request[$i]['detalle'] = ($legacyQueryResult = mysqli_query($this->linkbd,$sqlDet)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            }
            return $request;
        }
        public function updateStatus($id,$estado){
            insertAuditoria("teso_auditoria","teso_funciones_id",2,"Editar",$id);
            $sql = "UPDATE tesoretenciones SET estado = '$estado' WHERE codigo = $id";
            $request = mysqli_query($this->linkbd,$sql);
            return $request;
        }
        public function selectInfo($id){
            $this->intId = $id;
            $sql = "SELECT * FROM tesoretenciones WHERE codigo = '$this->intId'";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
            if(!empty($request)){
                $maxVersion = getVersionIngresosCcpet();
                $sqlDet = "SELECT DISTINCT tr.*, 
                tp.cod_presu,
                tp.cuentapres,
                tp.cuenta_clasificadora,
                tp.fuente,
                tp.seccion
                FROM tesoretenciones_det  tr
                INNER JOIN tesoretenciones_det_presu tp ON tr.codigo = tp.codigo AND tp.cod_presu = tr.cod_presu
                WHERE tr.codigo = '$this->intId'";
                $arrDet = ($legacyQueryResult = mysqli_query($this->linkbd,$sqlDet)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
                $totalDet = count($arrDet);
                for ($i=0; $i < $totalDet; $i++) {
                    $det = $arrDet[$i];
                    if($det['fuente'] != ""){
                        $sqlFuente = "SELECT codigo_fuente as codigo, nombre FROM ccpet_fuentes_cuipo WHERE version = '1' AND codigo_fuente = '$det[fuente]'";
                        $arrData = ($legacyQueryResult = mysqli_query($this->linkbd,$sqlFuente)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
                        $arrData = !empty($arrData) ? $arrData : ["codigo"=>"","nombre"=>""];
                        $det['fuente'] = $arrData;
                    }else{
                        $det['fuente'] = ["codigo"=>"","nombre"=>""];
                    }
                    if($det['cuentapres'] != ""){
                        $sqlPtto =  "SELECT
                            IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)) AS codigo,
                            IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar)) AS nombre,
                            t1.tipo
                        FROM cuentasingresosccpet t1
                        INNER JOIN cuentasingresosccpetseleccionadas t2 ON t1.codigo = t2.codigo
                        WHERE t1.version = $maxVersion AND t1.codigo = '$det[cuentapres]'";
                        $arrData = ($legacyQueryResult = mysqli_query($this->linkbd,$sqlPtto)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
                        $arrData = !empty($arrData) ? $arrData : ["codigo"=>"","nombre"=>""];
                        $det['cuentapres'] = $arrData;
                    }else{
                         $det['cuentapres'] = ["codigo"=>"","nombre"=>""];
                    }
                    if($det['seccion'] != ""){
                        $sqlSeccion = "SELECT id_seccion_presupuestal as codigo, nombre
                        FROM pptoseccion_presupuestal WHERE estado='S' AND id_seccion_presupuestal = $det[seccion]";
                        $arrData = ($legacyQueryResult = mysqli_query($this->linkbd,$sqlSeccion)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null;
                        $arrData = !empty($arrData) ? $arrData : ["codigo"=>"","nombre"=>""];
                        $det['seccion'] = $arrData;
                    }else{
                        $det['seccion'] = ["codigo"=>"","nombre"=>""];
                    }
                    $arrDet[$i] = $det;
                }
                $request['detalle'] = $arrDet;
            }
            return $request;
        }
        public function selectFuentes(){
            $sql="SELECT codigo_fuente as codigo, nombre
            FROM ccpet_fuentes_cuipo
            WHERE version = '1' ORDER BY codigo_fuente ASC";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];;
            return $request;
        }
    }
?>
