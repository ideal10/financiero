<?php
namespace App\Http\Controllers;

    use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
    use PhpOffice\PhpSpreadsheet\IOFactory;

    class TransBaseGravableController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function base(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"isModal=true","nombre"=>"Cargar bases"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal","nombre"=>""],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/ModuloPlantilla/buscar","nombre"=>""],
                ];
                $data['titulo_pagina'] = "Bases gravables";
                $data['nombre_tipo_pagina'] = "";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "trans";
                $data['js'] = "trans_base_gravable.js";
                $this->view->getView($this,"trans-base-gravable",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function excel(){
            if(!empty($_SESSION)){
                $data['titulo_pagina'] = "BASE GRAVABLE DE VEHICULOS'";
                $data['modulo'] = "ÁREA DE MOVILIDAD";
                $data['nombre_archivo'] ="plantilla_base_gravable_".random_int(0, mt_getrandmax())*1000;
                $this->view->getView($this,"trans-base-gravable-excel-plantilla",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function upload(){
            if(!empty($_SESSION)){
                //$this->resetTables();exit;

                $intVigencia = intval($_POST['vigencia']);
                $tmpfname = $_FILES['file']['tmp_name'];
                $excelReader = IOFactory::createReaderForFile($tmpfname);
                $excelObj = $excelReader->load($tmpfname);
                $sheet = $excelObj->getSheet(0);
                $lastRow = $sheet->getHighestRow();
                $lastColumnString = $sheet->getHighestColumn();
                $startColumnInt = Coordinate::columnIndexFromString("I");
                $lastColumnInt = Coordinate::columnIndexFromString($lastColumnString);
                $arrData = [];
                $strTipo = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("B4")->getValue()))));
                $tipo = $this->model->select("SELECT id FROM trans_caracterizacion_tipo WHERE nombre = '$strTipo'");
                if(empty($tipo)){
                    $tipo = $this->model->insert("INSERT INTO trans_caracterizacion_tipo (nombre) VALUES(?)",[$strTipo]);
                }else{
                    $tipo = $tipo['id'];
                }
                insertAuditoria("trans_auditoria","trans_funciones_id",100,"Crear",$intVigencia,"Base gravable","trans_funciones");
                $this->model->delete("DELETE FROM trans_base_gravable WHERE tipo = $tipo AND vigencia = $intVigencia");
                //Formatos
                for ($i=4; $i <= $lastRow ; $i++) {
                    $marca = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("D$i")->getValue()))));
                    if($marca !=""){
                        $clase = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("C$i")->getValue()))));
                        $id = strClean($sheet->getCell("A$i")->getValue());
                        $tipo = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("B$i")->getValue()))));
                        $linea = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("E$i")->getValue()))));
                        $cilindraje = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("F$i")->getValue()))));
                        $capacidad = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("G$i")->getValue()))));
                        $pasajeros = ucfirst(strtolower(replaceChar(strClean($sheet->getCell("H$i")->getValue()))));


                        $arrTablas = $this->model->checkCaracterizacion($tipo,$clase,$cilindraje,$pasajeros,$capacidad,$marca,$linea);
                        $colModelo = "I";
                        for ($j=$startColumnInt; $j <= $lastColumnInt; $j++) {
                            $modelo = $sheet->getCell($colModelo."3")->getValue();
                            $valor = doubleval(str_replace([",","$","."],"",$sheet->getCell($colModelo.$i)->getValue()));
                            if($modelo!="" && $valor!=0.0){
                                $data = [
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
                                ];
                                array_push($arrData,$data);
                            }
                            $colModelo++;
                        }
                    }

                }
                $request = $this->model->insertData($arrData);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "tipos"=>$this->model->selectTipos(),
                    "clases"=>$this->model->selectClases(),
                    "marcas"=>$this->model->selectMarcas(),
                    "lineas"=>$this->model->selectLineas(),
                    "modelos"=>$this->model->selectModelos(),
                    "vigencias"=>$this->model->selectVigencias(),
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
                $request = $this->model->selectSearch($intPaginas,$strVigencia,$intPaginaNow, $strTipo, $strClase, $strMarca, $strLinea, $strModelo,$strBuscar);
                $arrData = $request['data'];
                $totalPaginas = $request['total'];
                $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $totalPaginas) {
                    $startPage = max(1, $totalPaginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $totalPaginas+1);
                $arrResponse = ["data"=>$arrData,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPaginas];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

?>
