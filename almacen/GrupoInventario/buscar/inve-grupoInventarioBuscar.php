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

            $sql = "SELECT codigo,nombre,estado,concepent
            FROM almgrupoinv
            WHERE (nombre LIKE '$search%' OR codigo LIKE '$search%') AND estado ='S' ORDER BY codigo DESC LIMIT $startRows, $perPage";
            $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
            $totalRows = intval((($legacyQueryResult = mysqli_query($this->linkbd,
                "SELECT count(*) as total
                FROM almgrupoinv
            WHERE (nombre LIKE '$search%' OR codigo LIKE '$search%') AND estado ='S' ORDER BY codigo DESC LIMIT $startRows, $perPage")) instanceof \mysqli_result ? $legacyQueryResult->fetch_assoc() : null)['total']);
            $totalPages = $totalRows > 0 ? ceil($totalRows/$perPage) : 1;
            $arrResponse = ["status"=>true,"data"=>$request,"total"=>$totalRows,"total_pages"=>$totalPages];
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }
    }
?>
