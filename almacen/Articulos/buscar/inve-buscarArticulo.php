<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    if($_POST){
        $obj = new Articulo();
        if($_POST['action']=="search"){
            $currentPage = intval($_POST['page']); 
            $obj->search($_POST['search'],$currentPage);
        }
    }

    class Articulo{
        private $linkbd;
        private $strCodigoArticulo;
        private $strCodigoGrupo;
        private $strCodigoBien;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function search(string $search,int $currentPage){
            $perPage = 200;
            $startRows = ($currentPage-1) * $perPage;
            $totalRows = 0;

            $sql = "SELECT codigo,nombre,codunspsc,grupoinven,estado, CONCAT(grupoinven,codigo) as codigo_articulo
            FROM almarticulos 
            WHERE nombre like '$search%' OR CONCAT(grupoinven,codigo) like '$search%' 
            ORDER BY length(codigo),codigo LIMIT $startRows, $perPage";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            $totalRows = intval((($legacyQueryResult = mysqli_query($this->linkbd,
                "SELECT count(*) as total 
                FROM almarticulos 
                WHERE nombre like '$search%' OR CONCAT(grupoinven,codigo) like '$search%' ")) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['total']);
            if(!empty($request)){
                $total = count($request);   
                for ($i=0; $i < $total ; $i++) { 
                    $this->strCodigoGrupo = $request[$i]['grupoinven'];
                    $this->strCodigoArticulo = $this->strCodigoGrupo.$request[$i]['codigo'];
                    $this->strCodigoBien = $request[$i]['codunspsc'];
                    $sql = "SELECT unidad FROM almarticulos_det WHERE articulo = '$this->strCodigoArticulo'";
                    $request[$i]['unidad'] = (($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['unidad'];
                    $request[$i]['grupoinven'] = $this->strCodigoGrupo." - ".(($legacyQueryResult = mysqli_query(
                        $this->linkbd,"SELECT nombre FROM almgrupoinv WHERE codigo ='$this->strCodigoGrupo'"
                    )) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['nombre'];
                    $request[$i]['codunspsc'] = $this->strCodigoBien." - ".(($legacyQueryResult = mysqli_query(
                        $this->linkbd,
                        "SELECT titulo FROM ccpetbienestransportables 
                        WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables)  AND LENGTH(grupo) = 7 AND grupo ='$this->strCodigoBien'"
                    )) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['titulo'];
                }
            }
            $totalPages = $totalRows > 0 ? ceil($totalRows/$perPage) : 1;
            $arrResponse = ["status"=>true,"data"=>$request,"total"=>$totalRows,"total_pages"=>$totalPages];
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }
    }
?>