<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../PHPExcel/Classes/PHPExcel.php';
    require_once '../models/BaseCarteraModel.php';

    session_start();
    class BaseCarteraController extends BaseCarteraModel{
        public function upload(){
            if(!empty($_SESSION)){
                $tmpfname = $_FILES['file']['tmp_name'];
                $excelReader = PHPExcel_IOFactory::createReaderForFile($tmpfname);
                $excelObj = $excelReader->load($tmpfname);
                $sheet = $excelObj->getSheet(0);
                $intVigencia = strClean($sheet->getCell("B2")->getValue());
                $lastRow = $sheet->getHighestRow();
                $this->delete("DELETE FROM trans_cartera WHERE vigencia = $intVigencia");
                //Formatos
                for ($i=2; $i < $lastRow ; $i++) {
                    $strPlaca = strtoupper(replaceChar(strClean($sheet->getCell("C$i")->getValue())));
                    $strVigencia = strClean($sheet->getCell("B$i")->getValue());
                    $strPeriodo = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AL$i")->getValue()))));
                    $intAvaluo = intval(str_replace([",","$"],"",$sheet->getCell("E$i")->getValue()));
                    $intValorDescuento = intval(str_replace([",","$"],"",$sheet->getCell("F$i")->getValue()));
                    $intValorInteres = intval(str_replace([",","$"],"",$sheet->getCell("G$i")->getValue()));
                    $intValorPago = intval(str_replace([",","$"],"",$sheet->getCell("J$i")->getValue()));
                    $intValorSinDescuento = intval(str_replace([",","$"],"",$sheet->getCell("N$i")->getValue()));
                    $intValorDescMatricula = intval(str_replace([",","$"],"",$sheet->getCell("P$i")->getValue()));
                    $intValorSancion = intval(str_replace([",","$"],"",$sheet->getCell("Q$i")->getValue()));
                    $intValorDepartamento =intval($sheet->getCell("U$i")->getValue());
                    $intValorMunicipio = intval($sheet->getCell("V$i")->getValue());
                    $intValorInteresTotal = intval(str_replace([",","$"],"",$sheet->getCell("AN$i")->getValue()));
                    $intValorSancionTotal = intval(str_replace([",","$"],"",$sheet->getCell("AO$i")->getValue()));
                    $intValorAnterior = intval(str_replace([",","$"],"",$sheet->getCell("R$i")->getValue()));
                    $intValorSaldoPagar = intval(str_replace([",","$"],"",$sheet->getCell("S$i")->getValue()));
                    $intValorSaldoFavor = intval(str_replace([",","$"],"",$sheet->getCell("W$i")->getValue()));
                    $intSemaforizacion = intval($sheet->getCell("T$i")->getValue());
                    $strDocumento = strtoupper(replaceChar(strClean($sheet->getCell("AQ$i")->getValue())));
                    $strNombre = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AP$i")->getValue()))));
                    $intPorcentajeDescuento = floatval($sheet->getCell("X$i")->getValue());
                    $intPorcentajeInteres = floatval($sheet->getCell("Y$i")->getValue());
                    $intModelo = intval($sheet->getCell("Z$i")->getValue());
                    $strAntiguo = strtoupper(replaceChar(strClean($sheet->getCell("AC$i")->getValue())));
                    $strBlindado = strtoupper(replaceChar(strClean($sheet->getCell("AE$i")->getValue())));
                    $strCilindraje = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AF$i")->getValue()))));
                    $strCarroceria = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("AJ$i")->getValue()))));
                    $intIdCarroceria = intval($sheet->getCell("AB$i")->getValue());
                    $intTarifa = floatval($sheet->getCell("K$i")->getValue());
                    $intDiasInteres = intval($sheet->getCell("H$i")->getValue());
                    $strEstado = strtolower(replaceChar(strClean($sheet->getCell("L$i")->getValue())));
                    $strFechaTransaccion = replaceChar(strClean($sheet->getCell("M$i")->getValue()));
                    $strFechaRadicacion = replaceChar(strClean($sheet->getCell("AR$i")->getValue()));
                    $arrFechaTransaccion = explode("/",$strFechaTransaccion);
                    $arrFechaRadicacion = explode("/",$strFechaRadicacion);
                    $strFechaTransaccion = $arrFechaTransaccion[2]."-".$arrFechaTransaccion[1]."-".$arrFechaTransaccion[0];
                    $strFechaRadicacion = $arrFechaRadicacion[2]."-".$arrFechaRadicacion[1]."-".$arrFechaRadicacion[0];
                    $strAntiguo = $strAntiguo == "SI" ? "S" : "N";
                    $strBlindado = $strBlindado == "SI" ? "S" : "N";
                    $strEstado = $strEstado == "cancelado" ? 1 : 0;
                    $this->insertCarroceria($intIdCarroceria,$strCarroceria);
                    $request = $this->insertData(
                        $strPlaca,
                        $strVigencia,
                        $strPeriodo,
                        $intAvaluo,
                        $intValorDescuento,
                        $intValorInteres,
                        $intValorPago,
                        $intValorSinDescuento,
                        $intValorDescMatricula,
                        $intValorSancion,
                        $intValorDepartamento,
                        $intValorMunicipio,
                        $intValorInteresTotal,
                        $intValorSancionTotal,
                        $intValorAnterior,
                        $intValorSaldoPagar,
                        $intValorSaldoFavor,
                        $intSemaforizacion,
                        $strDocumento,
                        $strNombre,
                        $intPorcentajeDescuento,
                        $intPorcentajeInteres,
                        $intModelo,
                        $strAntiguo,
                        $strBlindado,
                        $strCilindraje,
                        $intIdCarroceria,
                        $strCarroceria,
                        $intTarifa,
                        $intDiasInteres,
                        $strEstado,
                        $strFechaTransaccion,
                        $strFechaRadicacion
                    );
                    if($request > 0){
                        $arrResponse = array("status"=>true,"msg"=>"Cartera cargada correctamente");
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido cargar, inténte de nuevo.");
                        break;
                    }

                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "periodos"=>$this->selectPeriodos(),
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
                $strPeriodo = strtolower(replaceChar(strClean($_POST['periodo'])));
                $strPlaca = strtoupper(replaceChar(strClean($_POST['placa'])));
                $strVigencia = strtolower(replaceChar(strClean($_POST['vigencia'])));
                $strBuscar = ucfirst(strtolower(replaceChar(strClean($_POST['buscar']))));
                $request = $this->selectSearch($intPaginas,$strVigencia,$intPaginaNow, $strPeriodo,$strPlaca, $strBuscar);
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
        $obj = new BaseCarteraController();
        if($_POST['action'] == "upload"){
            $obj->upload();
        }else if($_POST['action'] == "get"){
            $obj->getData();
        }else if($_POST['action'] == "search"){
            $obj->getSearch();
        }
    }

?>
