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
        private $strVigencia;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
            $this->strVigencia = vigencia_usuarios($_SESSION['cedulausu']);
            //$this->strVigencia = "2023";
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
            $articulos = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $totalArticulos = count($articulos);
            for ($i=0; $i < $totalArticulos; $i++) { 
                $strArticuloCod = $articulos[$i]['codigo_articulo'];
                $articulos[$i]['unidad'] = mysqli_query(
                    $this->linkbd,
                    "SELECT unidad FROM almarticulos_det WHERE articulo = '$strArticuloCod'"
                )->fetch_assoc()['unidad'];
            }

            $request['articulos'] = $articulos;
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

            $requestRD = mysqli_fetch_all(mysqli_query(
                $this->linkbd,
                "SELECT idrp, SUM(valor) as total, vigencia, LEFT(productoservicio, 1) as tipo_producto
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
                    $request['registros'][$i] = mysqli_query($this->linkbd,
                    "SELECT DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,detalle,valor, consvigencia 
                    FROM ccpetrp 
                    WHERE consvigencia='$idRp' and vigencia='$this->strVigencia'")->fetch_assoc();
                }
            }
            echo json_encode($request,JSON_UNESCAPED_UNICODE);
            die();
        }
    }
?>