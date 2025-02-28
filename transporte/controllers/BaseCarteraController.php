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
                $arrData = [];
                $this->delete("DELETE FROM trans_cartera WHERE vigencia = $intVigencia");
                //Formatos
                for ($i=2; $i < $lastRow ; $i++) {
                    $strPlaca = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("C$i")->getValue()))));
                    $strVigencia = strClean($sheet->getCell("B$i")->getValue());
                    $strPeriodo = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AL$i")->getValue()))));
                    $intAvaluo = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("E$i")->getValue()))));
                    $intValorDescuento = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("F$i")->getValue()))));
                    $intValorInteres = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("G$i")->getValue()))));
                    $intValorPago = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("J$i")->getValue()))));
                    $intValorSinDescuento = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("N$i")->getValue()))));
                    $intValorDescMatricula = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("P$i")->getValue()))));
                    $intValorSancion = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("Q$i")->getValue()))));
                    $intValorDepartamento = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("U$i")->getValue()))));
                    $intValorMunicipio = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("V$i")->getValue()))));
                    $intValorInteresTotal = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AN$i")->getValue()))));
                    $intValorSancionTotal = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AO$i")->getValue()))));
                    $intValorAnterior = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("R$i")->getValue()))));
                    $intValorSaldoPagar = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("S$i")->getValue()))));
                    $intValorSaldoFavor = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("W$i")->getValue()))));
                    $intSemaforizacion = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("T$i")->getValue()))));
                    $strDocumento = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AQ$i")->getValue()))));
                    $strNombre = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AP$i")->getValue()))));
                    $intPorcentajeDescuento = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("X$i")->getValue()))));
                    $intPorcentajeInteres = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("Y$i")->getValue()))));
                    $intModelo = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("Z$i")->getValue()))));
                    $strAntiguo = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AC$i")->getValue()))));
                    $strBlindado = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AE$i")->getValue()))));
                    $strCilindraje = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AF$i")->getValue()))));
                    $strCarroceria = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AJ$i")->getValue()))));
                    $intIdCarroceria = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AB$i")->getValue()))));
                    $intTarifa = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("K$i")->getValue()))));
                    $intDiasInteres = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("H$i")->getValue()))));
                    $strEstado = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("L$i")->getValue()))));
                    $strFechaTransaccion = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("M$i")->getValue()))));
                    $strFechaRadicacion = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AR$i")->getValue()))));


                    // $arrTablas = $this->checkCaracterizacion($tipo,$clase,$cilindraje,$pasajeros,$capacidad,$marca,$linea);
                    // $colModelo = "M";
                    // for ($j=$startColumnInt; $j < $lastColumnInt; $j++) {
                    //     $modelo = $sheet->getCell($colModelo."5")->getValue();
                    //     $valor = $sheet->getCell($colModelo.$i)->getValue();
                    //     if($modelo!="" && $valor!=""){
                    //         $data = array(
                    //             "id"=>$id,
                    //             "tipo"=>$arrTablas[0]['id'],
                    //             "clase"=>$arrTablas[1]['id'],
                    //             "marca"=>$arrTablas[5]['id'],
                    //             "linea"=>$arrTablas[6]['id'],
                    //             "cilindraje"=>$arrTablas[2]['id'],
                    //             "capacidad"=>$arrTablas[4]['id'],
                    //             "pasajeros"=>$arrTablas[3]['id'],
                    //             "modelo"=>$modelo,
                    //             "valor"=>$valor,
                    //             "vigencia"=>$intVigencia
                    //         );
                    //         array_push($arrData,$data);
                    //     }
                    //     $colModelo++;
                    // }

                }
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
