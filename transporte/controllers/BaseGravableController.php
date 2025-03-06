<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/BaseGravableModel.php';

    session_start();
    class BaseGravableController extends BaseGravableModel{
        public function upload(){
            if(!empty($_SESSION)){
                //$this->resetTables();exit;

                $intVigencia = intval($_POST['vigencia']);
                $tmpfname = $_FILES['file']['tmp_name'];
                $excelReader = PHPExcel_IOFactory::createReaderForFile($tmpfname);
                $excelObj = $excelReader->load($tmpfname);
                $sheet = $excelObj->getSheet(0);
                $lastRow = $sheet->getHighestRow();
                $lastColumnString = $sheet->getHighestColumn();
                $startColumnInt = PHPExcel_Cell::columnIndexFromString("M");
                $lastColumnInt = PHPExcel_Cell::columnIndexFromString($lastColumnString);
                $arrData = [];
                $strTipo = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("F6")->getValue()))));
                $tipo = $this->select("SELECT id FROM trans_caracterizacion_tipo WHERE nombre = '$strTipo'");
                if(empty($tipo)){
                    $tipo = $this->insert("INSERT INTO trans_caracterizacion_tipo (nombre) VALUES(?)",[$strTipo]);
                }else{
                    $tipo = $tipo['id'];
                }
                $this->delete("DELETE FROM trans_base_gravable WHERE tipo = $tipo AND vigencia = $intVigencia");
                //Formatos
                for ($i=6; $i < $lastRow ; $i++) {
                    $id = strClean($sheet->getCell("C$i")->getValue());
                    $tipo = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("F$i")->getValue()))));
                    $clase = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("G$i")->getValue()))));
                    $marca = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("H$i")->getValue()))));
                    $linea = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("I$i")->getValue()))));
                    $cilindraje = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("J$i")->getValue()))));
                    $capacidad = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("K$i")->getValue()))));
                    $pasajeros = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("L$i")->getValue()))));


                    $arrTablas = $this->checkCaracterizacion($tipo,$clase,$cilindraje,$pasajeros,$capacidad,$marca,$linea);
                    $colModelo = "M";
                    for ($j=$startColumnInt; $j < $lastColumnInt; $j++) {
                        $modelo = $sheet->getCell($colModelo."5")->getValue();
                        $valor = $sheet->getCell($colModelo.$i)->getValue();
                        if($modelo!="" && $valor!=""){
                            $data = array(
                                "id"=>$id,
                                "tipo"=>$arrTablas[0]['id'],
                                "clase"=>$arrTablas[1]['id'],
                                "marca"=>$arrTablas[5]['id'],
                                "linea"=>$arrTablas[6]['id'],
                                "cilindraje"=>$arrTablas[2]['id'],
                                "capacidad"=>$arrTablas[4]['id'],
                                "pasajeros"=>$arrTablas[3]['id'],
                                "modelo"=>$modelo,
                                "valor"=>$valor,
                                "vigencia"=>$intVigencia
                            );
                            array_push($arrData,$data);
                        }
                        $colModelo++;
                    }

                }
                $request = $this->insertData($arrData);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "tipos"=>$this->selectTipos(),
                    "clases"=>$this->selectClases(),
                    "marcas"=>$this->selectMarcas(),
                    "lineas"=>$this->selectLineas(),
                    "modelos"=>$this->selectModelos(),
                    "vigencias"=>$this->selectVigencias(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getSearch(){
            if(!empty($_SESSION)){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                $strClase = strtolower(replaceChar(strClean($_POST['clase'])));
                $strMarca = strtolower(replaceChar(strClean($_POST['marca'])));
                $strLinea = strtolower(replaceChar(strClean($_POST['linea'])));
                $strModelo = strtolower(replaceChar(strClean($_POST['modelo'])));
                $strVigencia = strtolower(replaceChar(strClean($_POST['vigencia'])));
                $strBuscar = ucfirst(strtolower(replaceChar(strClean($_POST['buscar']))));
                $request = $this->selectSearch($intPaginas,$strVigencia,$intPaginaNow, $strTipo, $strClase, $strMarca, $strLinea, $strModelo,$strBuscar);
                $arrData = $request['data'];
                $totalPaginas = $request['total'];
                $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $totalPaginas) {
                    $startPage = max(1, $totalPaginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $totalPaginas+1);
                $arrResponse = array("data"=>$arrData,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPaginas);
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new BaseGravableController();
        if($_POST['action'] == "upload"){
            $obj->upload();
        }else if($_POST['action'] == "get"){
            $obj->getData();
        }else if($_POST['action'] == "search"){
            $obj->getSearch();
        }
    }

?>
