<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    /*
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

    if($_POST){
        $intId = intval($_POST['id']);
        $strVigenciaActual = vigencia_usuarios($_SESSION['cedulausu']);
        $sql = "SELECT *,DATE_FORMAT(fechaestinicio,'%d/%m/%Y') as fechaestinicio,DATE_FORMAT(fecharegistro,'%d/%m/%Y') as fecharegistro FROM contraplancompras WHERE vigencia = '$strVigenciaActual' AND id = $intId";
        $request = mysqli_query($linkbd,$sql)->fetch_assoc();
        if(!empty($request)){
            $duracion = explode('/',$request['duracionest']);
            $arrResponsable = explode('-',$request['contacto_respon']);
            $arrProductos = explode('-',$request['codigosunspsc']);
            $arrClasificadores = explode('-',$request['clasificador']);
            $request['modalidades'] =mysqli_fetch_all(mysqli_query($linkbd,'SELECT * FROM contramodalidad'),MYSQLI_ASSOC);
            $request['contacto_respon'] = array('nombre'=>$arrResponsable[0],"cargo"=>$arrResponsable[1]);
            $request['duracionest'] = array('dias'=>$duracion[0],'meses'=>$duracion[1]);

            foreach ($arrProductos as $i => $codigo) {
                $producto = mysqli_query($linkbd, "SELECT codigo, nombre FROM productospaa WHERE codigo = $codigo")->fetch_assoc();
                $clasificacion = mysqli_query($linkbd, "SELECT grupo, titulo FROM ccpetbienestransportables WHERE grupo = {$arrClasificadores[$i]}")->fetch_assoc();
                
                $request['productos'][$i] = array(
                    "codigo" => $producto['codigo'],
                    "nombre" => $producto['nombre'],
                    "cpc" => $clasificacion['grupo'],
                    "cpc_titulo" => $clasificacion['titulo']
                );
            }
            
            $arrResponse = array("status"=>true,"msg"=>"Datos traidos","data"=>$request);
        }else{
            $arrResponse = array("status"=>false,"msg"=>"Error de datos");
        }
        echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
    }
    die();*/

    
    if($_POST){
        $objCompra = new Compras();
        if($_POST['action']=='getCompra'){
            $objCompra->getCompra($_POST['id']);
        }else if($_POST['action'] == 'search'){
            $objCompra->search($_POST['option'],$_POST['search'],$_POST['type']);
        }else if($_POST['action'] =='type'){
            $objCompra->showByType($_POST['type']);
        }
    }

    class Compras{
        private $linkbd;
        private $intId;

        private $intType;
        private $strVigencia;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset('UTF-8');
            $this->strVigencia = vigencia_usuarios($_SESSION['cedulausu']);
        }

        public function getCompra(int $id){
            $this->intId = intval($id);
            $sql = "SELECT *,DATE_FORMAT(fechaestinicio,'%d/%m/%Y') as fechaestinicio,DATE_FORMAT(fecharegistro,'%d/%m/%Y') as fecharegistro FROM contraplancompras WHERE vigencia = '$this->strVigencia' AND id = $this->intId";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            if(!empty($request)){
                $duracion = explode('/',$request['duracionest']);
                $arrResponsable = explode('-',$request['contacto_respon']);
                $arrProductos = explode('-',$request['codigosunspsc']);
                $arrClasificadores = explode('-',$request['clasificador']);
                $arrFuentes = strpos($request['fuente'],'-') ? explode('-',$request['fuente']) : [$request['fuente']];
                $request['modalidades'] =mysqli_fetch_all(mysqli_query($this->linkbd,'SELECT * FROM contramodalidad'),MYSQLI_ASSOC);
                $request['contacto_respon'] = array('nombre'=>$arrResponsable[0],"cargo"=>$arrResponsable[1]);
                $request['duracionest'] = array('dias'=>$duracion[0],'meses'=>$duracion[1]);

                foreach ($arrProductos as $i => $codigo) {
                    $producto = mysqli_query($this->linkbd, "SELECT codigo, nombre FROM productospaa WHERE codigo = $codigo")->fetch_assoc();
                    $clasificacion = mysqli_query($this->linkbd, 
                    "SELECT grupo, titulo
                    FROM ccpetbienestransportables
                    WHERE grupo = {$arrClasificadores[$i]}
                    UNION
                    SELECT grupo, titulo
                    FROM ccpetservicios
                    WHERE grupo = {$arrClasificadores[$i]}")->fetch_assoc();
                    
                    $request['productos'][$i] = array(
                        "codigo" => $producto['codigo'],
                        "nombre" => $producto['nombre'],
                        "cpc" => $clasificacion['grupo'],
                        "cpc_titulo" => $clasificacion['titulo']
                    );
                }
                foreach($arrFuentes as $i => $fuente){
                    $data = mysqli_query($this->linkbd, "SELECT codigo_fuente, nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$fuente'")->fetch_assoc();
                    if(!empty($data)){
                        $request['fuentes'][$i] = array("codigo"=>$data['codigo_fuente'],"nombre"=>$data['nombre']);
                    }
                }
                $arrResponse = array("status"=>true,"msg"=>"Datos adquiridos","data"=>$request);
            }else{
                $arrResponse = array("status"=>false,"msg"=>"Error de datos");
            }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }
        public function search(string $option,string $search, $type ){
            //var_dump("option:".$option." search:".$search);
            if($search!=""){
                if($option == "producto"){
                    $request = mysqli_fetch_all(mysqli_query($this->linkbd,
                        "SELECT codigo, nombre 
                        FROM productospaa 
                        WHERE tipo = '5' AND estado = 'S' AND (nombre like '$search%' OR codigo like '$search%') ORDER BY codigo ASC"
                    ),MYSQLI_ASSOC);
                }else if($option == "fuente"){
                    $request = mysqli_fetch_all(mysqli_query($this->linkbd,
                        "SELECT codigo_fuente as codigo, nombre 
                        FROM ccpet_fuentes_cuipo WHERE version=(SELECT MAX(version) 
                        FROM ccpet_fuentes_cuipo ) AND (codigo_fuente like '$search%' OR nombre like '$search%')"
                    ),MYSQLI_ASSOC);
                }else if($option == "clasificacion" && $type != null){
                    $request = $this->showByType($type,$search);
                }else if($option=="cod_producto"){
                    $request = mysqli_query($this->linkbd,"SELECT codigo,nombre FROM productospaa WHERE codigo = '$search'")->fetch_assoc();
                }else if($option=="cod_bien"){
                    $request = mysqli_query($this->linkbd,
                    "SELECT grupo, titulo 
                    FROM ccpetbienestransportables 
                    WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 7 AND grupo='$search'
                    UNION
                    SELECT grupo, titulo 
                    FROM ccpetservicios 
                    WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 5 AND grupo='$search'"
                    )->fetch_assoc();
                }else if($option=="cod_fuente"){
                    $request = mysqli_query($this->linkbd,
                    "SELECT codigo_fuente as codigo, nombre 
                    FROM ccpet_fuentes_cuipo WHERE version=(SELECT MAX(version) 
                    FROM ccpet_fuentes_cuipo ) AND codigo_fuente ='$search'")->fetch_assoc();
                }
                if(!empty($request)){
                    $arrResponse = array("status"=>true,"msg"=>"Datos adquiridos","data"=>$request);
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Datos no encontrados");
                }
            }else{
                $arrResponse = array("status"=>false,"msg"=>"Error de datos");
            }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }
        public function showByType($type,$search=null){
            $this->intType = intval($type);
            $sql="";
            $request ="";
            if($search != null){
                if($this->intType >= 70 && $this->intType <=94){
                    $sql = "SELECT grupo, titulo 
                    FROM ccpetservicios 
                    WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 5 AND grupo LIKE '$search%' OR titulo LIKE '$search%'
                    ORDER BY grupo ASC";
                }else{
                    $sql = "SELECT grupo, titulo 
                    FROM ccpetbienestransportables 
                    WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables)  AND LENGTH(grupo) = 7 AND grupo LIKE '$search%' OR titulo LIKE '$search%' 
                    ORDER BY grupo ASC";
                    
                }
                $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
                return $request;
            }else{
                if($this->intType >= 70 && $this->intType <=94){
                    $sql = "SELECT grupo, titulo FROM ccpetservicios WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 5 ORDER BY grupo ASC";
                }else{
                    $sql="SELECT grupo,titulo FROM ccpetbienestransportables WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables)  AND LENGTH(grupo) = 7 ORDER BY grupo ASC";
                }
                $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>