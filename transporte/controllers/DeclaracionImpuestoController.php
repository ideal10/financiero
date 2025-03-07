<?php
    require_once '../../tcpdf/tcpdf_include.php';
    require_once '../../tcpdf/tcpdf.php';
    require_once '../../Librerias/core/Helpers.php';
    require_once '../models/DeclaracionImpuestoModel.php';

    session_start();
    class MYPDF extends TCPDF {

		public function Header()
		{
			$request = configBasica();
            $strNit = $request['nit'];
            $strRazon = $request['razonsocial'];

			//Parte Izquierda
			$this->Image('../../imagenes/escudo.jpg',  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 190, 25, 1,'');
			$this->Cell(0.1);
			$this->Cell(26,25,'','R',0,'L');
			$this->SetY(8);
			$this->SetX(40);
			$this->SetFont('helvetica','B',9);
			$this->Cell(140,15,strtoupper("$strRazon"),0,0,'C');
			$this->SetFont('helvetica','B',7);
			$this->SetY(12);
			$this->SetX(40);
			$this->Cell(140,15,'NIT: '.$strNit,0,0,'C');
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',9);
			$this->SetY(23);
			$this->SetX(36);
            $this->Cell(164,12,"DECLARACIÓN DE IMPUESTO VEHICULAR",'T',0,'C');


            $this->SetFont('helvetica','B',7);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ". date("d/m/Y"),"L",0,'L');
			$this->SetY(17);
			$this->SetX(167);
            $this->Cell(35,6,"","L",0,'L');

            $this->SetFont('helvetica','B',7);
			$this->SetY(15);
			$this->SetX(167);
			$this->Cell(30,7," DECLARACION: ". ID,"L",0,'L');
			$this->SetY(25);
			$this->SetX(167);
            $this->Cell(35,6,"","",0,'L');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
            if(MOV=="401"){
                $img_file = './assets/img/reversado.png';
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 0);
            }
		}
		public function Footer(){

			$request = configBasica();
            $strDireccion = $request['direccion'] != "" ? "Dirección: ".strtoupper($request['direccion']) : "";
            $strWeb = $request['web'] != "" ? "Pagina web: ".strtoupper($request['web']) :"";
            $strEmail = $request['email'] !="" ? "Email: ".strtoupper($request['email']) :"";
            $strTelefono = $request['telefono'] != "" ? "Telefonos: ".$request['telefono'] : "";
            $strUsuario = searchUser($_SESSION['cedulausu'])['nom_usu'];
			$strNick = $_SESSION['nickusu'];
			$strFecha = date("d/m/Y H:i:s");
			$strIp = $_SERVER['REMOTE_ADDR'];

            $this->setY(230);
            $this->setX(10);
            $this->SetFont('helvetica','B',9);
            $this->SetFillColor(51, 153, 204);
            $this->SetTextColor(255,255,255);
            $this->cell(85,4,'Firma','LRTB',0,'C',1);
            $this->ln();
            $this->setX(10);
            $this->SetFont('helvetica','',7);
            $this->SetTextColor(0,0,0);
            $this->SetFillColor(255,255,255);
            $this->cell(85,20,'','LRTB',0,'L',1);
            $this->ln();
            $this->setX(10);
            $this->cell(85,4," Nombre: ".strtoupper( NOMBRE),'LRTB',0,'L',1);
            $this->ln();
            $this->setX(10);
            $this->cell(85,4," CC/NIT: ".strtoupper( CC),'LRTB',0,'L',1);

            $this->setY(230);
            $this->setX(115);
            $this->SetFont('helvetica','B',9);
            $this->SetFillColor(51, 153, 204);
            $this->SetTextColor(255,255,255);
            $this->cell(85,4,'Timbre y sello del banco','LRTB',0,'C',1);
            $this->ln();
            $this->setX(115);
            $this->SetFont('helvetica','',7);
            $this->SetTextColor(0,0,0);
            $this->SetFillColor(255,255,255);
            $this->cell(85,20,'','LR',0,'L',1);
            $this->ln();
            $this->setX(115);
            $this->cell(85,4,"",'LR',0,'L',1);
            $this->ln();
            $this->setX(115);
            $this->cell(85,4,"",'LRB',0,'L',1);

            $this->ln();
            $this->ln();
            $this->ln();

			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
			$strDireccion $strTelefono
			$strEmail $strWeb
			EOD;
			$this->SetFont('helvetica', 'I', 6);
			$this->Cell(190,10,'','T',0,'T');
			$this->ln(2);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);

			$this->Cell(50, 10, 'Hecho por: '.$strUsuario, 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}
    class DeclaracionImpuestoController extends DeclaracionImpuestoModel{

        public function getData(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "vigencias"=>$this->selectVigencias(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function save(){
            if(!empty($_SESSION)){
                $arrImpuestos = json_decode($_POST['impuestos'],true);
                $arrAuto = json_decode($_POST['automotor'],true);
                $arrTotales = json_decode($_POST['totales'],true);
                if(empty($arrImpuestos)){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos.");
                }else{
                    $strFecha = strClean($_POST['fecha']);
                    $request = $this->insertData($strFecha,$arrAuto,$arrTotales);
                    if($request > 0){
                        $requestDet = $this->insertDet($request,$arrImpuestos);
                        if($requestDet > 0){
                            insertAuditoria("trans_auditoria","trans_funciones_id",41,"Crear",$request,"Impuesto vehicular","trans_funciones");
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"Error al guardar vigencias.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getEdit(){
            if(!empty($_SESSION)){
                $intId = intval($_POST['codigo']);
                $request = $this->selectEdit($intId);
                if(!empty($request)){
                    $arrResponse = array("status"=>true,"data"=>$request,"consecutivos"=>getConsecutivos("trans_impuesto_cab","id"));
                }else{
                    $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("trans_impuesto_cab","id")-1);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSearch(){
            if(!empty($_SESSION)){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                $strBuscar = strtolower(replaceChar(strClean($_POST['buscar'])));
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $strPlaca = strtoupper(replaceChar(strClean($_POST['placa'])));
                $strDocumento = strtoupper(replaceChar(strClean($_POST['documento'])));
                if($strTipo=="placas"){
                    $request = $this->selectPlacas($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo=="buscar"){
                    $request = $this->selectSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo,$strPlaca,$strDocumento);
                }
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
        public function changeData(){
            if(!empty($_SESSION)){

            }
            die();
        }
        public function getImpuesto(){
            if(!empty($_SESSION)){
                $objFechaActual = new DateTime("now");
                $intVigenciaActual = date_format($objFechaActual,"Y");
                $intMesActual = date_format($objFechaActual,"n");
                $arrData = json_decode($_POST['data'],true);
                $request = $this->selectPlaca($arrData['placa']);
                $strFecha = strClean($_POST['fecha']);
                $objFechaPago = new DateTime(strClean($strFecha));
                if(!empty($request)){
                    if($request['fecha_tramite'] != "" ){
                        $objFechaTramite = new DateTime($request['fecha_tramite']);
                        $intVigenciaTramite = date_format(new DateTime($request['fecha_tramite']),"Y")+1;
                        $objFechaTramite = new DateTime($intVigenciaTramite."-01-01");
                        $arrVigencias = [];
                        for ($i=$intVigenciaTramite; $i <= $intVigenciaActual; $i++) {
                            array_unshift($arrVigencias,$i);
                        }
                        $arrCartera = $this->selectCartera($request['placa']);
                        $arrImpuestos = [];
                        foreach ($arrVigencias as $det) {
                            $intVigencia = $det;
                            $arrPagas = array_filter($arrCartera,function($e)use($intVigencia){return $intVigencia == $e;});
                            if(empty($arrPagas)){
                                $intAvaluo = $this->selectAvaluo($arrData['clase_id'],$arrData['marca_id'],$arrData['linea_id'],$arrData['modelo'],$arrData['cilindraje_id'],$intVigencia);
                                $intAvaluo = $arrData['antiguo'] == "S" ? $intAvaluo/2 : $intAvaluo;
                                $intAvaluo = $arrData['blindaje'] == "S" ? $intAvaluo*1.10 : $intAvaluo;;
                                $intAvaluo = round($intAvaluo);
                                $intTarifa = $this->selectTarifa($arrData['tipo_id'],$intAvaluo);
                                $intDescuento = 0;
                                $intImpuesto = $intAvaluo*($intTarifa/100);
                                $intImpuestoDesc = 0;
                                $intSancion = 0;
                                //Calculo de mora
                                $intSemaforizacion = 0;
                                $intDiasMora = 0;
                                $intInteresMora = 0;
                                if($intVigenciaActual != $intVigencia){
                                    $intDiasMora = $objFechaTramite->diff($objFechaPago)->days;
                                    $intInteresMora = $this->selectInteres($intMesActual,$intVigenciaActual,$intDiasMora,$intImpuesto);
                                    $intSancion = $this->selectSancion($intVigencia);
                                }
                                if($intVigenciaActual == $intVigencia){
                                    $intDescuento = $this->selectDescuento($strFecha);
                                    $intImpuestoDesc = round($intImpuesto*$intDescuento);
                                }
                                /* if($intVigencia > $intVigenciaTramite){

                                } */
                                $intTotal = $intInteresMora+$intSancion+$intImpuesto-$intImpuestoDesc;
                                $data = array(
                                    "vigencia"=>$intVigencia,
                                    "avaluo"=>$intAvaluo,
                                    "tarifa"=>$intTarifa,
                                    "sancion"=>$intSancion,
                                    "descuento"=>$intDescuento,
                                    "impuesto"=>$intImpuesto,
                                    "impuesto_descuento"=>$intImpuestoDesc,
                                    "semaforizacion"=>$intSemaforizacion,
                                    "interes_mora"=>$intInteresMora,
                                    "dias_mora"=>$intDiasMora,
                                    "total"=>$intTotal,
                                    "selected"=>1
                                );
                                array_push($arrImpuestos,$data);
                            }
                        }
                        $arrResponse = array("status"=>true,"data"=>$arrImpuestos);
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"La fecha de matrícula es incorrecta.");
                    }
                }else{
                    $arrResponse = array("status"=>false,"msg"=>"La placa no existe, inténte de nuevo.");
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new DeclaracionImpuestoController();
        if($_POST['action'] == "get"){
            $obj->getData();
        }else if($_POST['action'] == "search"){
            $obj->getSearch();
        }else if($_POST['action']=="save"){
            $obj->save();
        }else if($_POST['action']=="edit"){
            $obj->getEdit();
        }else if($_POST['action']=="change"){
            $obj->changeData();
        }else if($_POST['action']=="impuesto"){
            $obj->getImpuesto();
        }

    }

?>
