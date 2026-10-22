<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if($_POST){
        $obj = new Articulo();
        if($_POST['action']=="get"){
            $obj->getData($_POST['codigo']);
        }
    }

    class Articulo{
        private $linkbd;
        private $strCodigoGrupo;
        private $strCodigoCentro;
        private $strVigencia;
        private $intIdCodigo;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
            $this->strVigencia = vigencia_usuarios($_SESSION['cedulausu']);
        }
        public function getData($id){
            if(!empty($_SESSION)){
                if($id > 0){
                    $request['documento'] = $this->selectDatosEntrada($id);
                    $arrResponse = array("status"=>true,"data"=>$request);
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function selectDatosEntrada($id){
            $this->intIdCodigo = $id;
            $sql = "SELECT *,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha FROM almginventario WHERE codigo = $this->intIdCodigo";
            $request['cabecera'] = (($__q = mysqli_query($this->linkbd, $sql)) ? $__q->fetch_assoc() : null);
            $idConsec = $request['cabecera']['consec'];
            $sqlAr = "SELECT *,unspsc as codunspsc,
                    codart as codigo,valorunit as valor,
                    valortotal as total, codcuentacre as credito,
                    cc as centro, concepto as debito, cantidad_entrada as cantidad
                    FROM almginventario_det WHERE tipomov = 1 AND tiporeg='07' AND codigo = $idConsec ORDER BY id_det DESC";
            $articulos = (($__q = mysqli_query($this->linkbd, $sqlAr)) ? mysqli_fetch_all($__q, MYSQLI_ASSOC) : []);
            $totalArt = count(is_array($articulos ?? null) ? $articulos : []);
            for ($j=0; $j < $totalArt ; $j++) { 
                $idBodega = $articulos[$j]['bodega'];
                $idCentro = $articulos[$j]['centro'];
                $idArticulo = $articulos[$j]['codart'];
                $articulos[$j]['bodega_nombre'] = ((($__q = mysqli_query($this->linkbd, "SELECT nombre FROM almbodegas WHERE id_cc='$idBodega'")) && ($__r = $__q->fetch_assoc())) ? ($__r['nombre'] ?? null) : null);
                $articulos[$j]['cc_nombre'] = ((($__q = mysqli_query($this->linkbd, "SELECT nombre FROM centrocosto WHERE id_cc='$idCentro'")) && ($__r = $__q->fetch_assoc())) ? ($__r['nombre'] ?? null) : null);
                $articulos[$j]['nombre'] = ((($__q = mysqli_query($this->linkbd, "SELECT nombre FROM almarticulos WHERE CONCAT(grupoinven,codigo) = '$idArticulo'")) && ($__r = $__q->fetch_assoc())) ? ($__r['nombre'] ?? null) : null);
            }
            $request['articulos'] = $articulos;
            return $request;
        }
    }
?>