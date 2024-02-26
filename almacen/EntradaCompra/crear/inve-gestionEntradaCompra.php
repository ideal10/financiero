<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    if($_POST){
        $obj = new Articulo();
        if($_POST['action']=="search"){
            $currentPage = intval($_POST['page']); 
            $obj->search($_POST['search'],$currentPage,$_POST['option']);
        }else if($_POST['action']=="get"){
            $obj->getData();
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
        public function search(string $search,int $currentPage,string $type){
            $perPage = 200;
            $startRows = ($currentPage-1) * $perPage;
            $totalRows = 0;
            if($type == "cod_articulo"){
                $sql = "SELECT nombre, CONCAT(grupoinven,codigo) as codigo_articulo
                FROM almarticulos WHERE CONCAT(grupoinven,codigo) = '$search'";
                $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
                $arrResponse = array("status"=>true,"data"=>$request);
            }else{
                $sql = "SELECT nombre, CONCAT(grupoinven,codigo) as codigo_articulo
                FROM almarticulos 
                WHERE nombre like '$search%' OR CONCAT(grupoinven,codigo) like '$search%' 
                ORDER BY length(codigo),codigo DESC LIMIT $startRows, $perPage";
                $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
                $totalRows = intval(mysqli_query($this->linkbd,
                    "SELECT count(*) as total 
                    FROM almarticulos 
                    WHERE nombre like '$search%' OR CONCAT(grupoinven,codigo) like '$search%' ")->fetch_assoc()['total']);
    
                $totalPages = $totalRows > 0 ? ceil($totalRows/$perPage) : 1;
                $arrResponse = array("status"=>true,"data"=>$request,"total"=>$totalRows,"total_pages"=>$totalPages);
            }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }
        public function getData(){
            $perPage = 200;
            $totalRows = intval(mysqli_query($this->linkbd,
                "SELECT count(*) as total 
                FROM almarticulos")->fetch_assoc()['total']);
            $totalPages = $totalRows > 0 ? ceil($totalRows/$perPage) : 1;

            $sql = "SELECT nombre, CONCAT(grupoinven,codigo) as codigo_articulo
            FROM almarticulos WHERE nombre !='' ORDER BY length(codigo),codigo DESC LIMIT 0, $perPage";
            $request['articulos'] = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $request['articulos_resultados'] = $totalRows;
            $request['articulos_paginas'] =$totalPages;
            $request['centros'] = mysqli_fetch_all(mysqli_query($this->linkbd,
            "SELECT * FROM centrocosto WHERE estado='S' ORDER BY id_cc"),MYSQLI_ASSOC);
            $request['bodegas'] = mysqli_fetch_all(mysqli_query($this->linkbd,
            "SELECT * FROM almbodegas WHERE estado='S' ORDER BY id_cc"),MYSQLI_ASSOC);
            $request['consecutivo'] = mysqli_query($this->linkbd,
            "SELECT consec FROM almginventario 
            WHERE tipomov='1' 
            AND tiporeg='01' 
            ORDER BY consec DESC",MYSQLI_ASSOC)->fetch_assoc()['consec']+1;
            echo json_encode($request,JSON_UNESCAPED_UNICODE);
            die();
        }
    }
?>