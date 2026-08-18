<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../tcpdf/tcpdf.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class RegistroExportController {
        public function exportPdf(){
            if(!empty($_SESSION)){
                $con = new Mysql();
                $arr_cab = json_decode($_POST["data_cab"], true);
                define("ESTADO", $arr_cab['estado']);
                $arr_det = json_decode($_POST["data_det"], true);

                $sql_rp = "SELECT detalle, tercero FROM ccpetrp WHERE vigencia = '$arr_cab[vig_rp]' AND consvigencia = $arr_cab[rp]";
                $row_rp = $con->select($sql_rp);
                $objeto_rp = $row_rp["detalle"];
                $doc_tercero = $row_rp["tercero"];
                $nombre_tercero = getNombreTercero($doc_tercero);
                
                $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
                $pdf->SetDocInfoUnicode (true);
                // set document information
                $pdf->SetCreator(PDF_CREATOR);
                $pdf->SetAuthor('IDEALSAS');
                $pdf->SetTitle('ENTRADA');
                $pdf->SetSubject('ENTRADA');
                $pdf->SetKeywords('TCPDF, PDF, example, test, guide');
                $pdf->SetMargins(10, 38, 10);// set margins
                $pdf->SetHeaderMargin(38);// set margins
                $pdf->SetFooterMargin(17);// set margins
                $pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
                // set some language-dependent strings (optional)
                if (@file_exists(dirname(__FILE__).'/lang/spa.php'))
                {
                    require_once(dirname(__FILE__).'/lang/spa.php');
                    $pdf->setLanguageArray($l);
                }
                $pdf->SetFillColor(255,255,255);
                $pdf->AddPage();
            

                $pdf->SetFont('helvetica','B',9);
                $pdf->SetFillColor(153,221,255);
                $pdf->MultiCell(190,6,"ENTRADA DE REGISTRO NO CONTABLE","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->SetFillColor(255,255,255);
                $pdf->SetTextColor(0,0,0);
                $pdf->SetFont('Helvetica','',8);
                $pdf->MultiCell(25,5,"CONSECUTIVO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(15,5,$arr_cab["consecutivo"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(20,5,"FECHA:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(20,5,$arr_cab["fecha"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,5,"REGISTRO PRESUPUESTAL:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(20,5,$arr_cab["rp"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,5,"VALOR TOTAL:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,5,"$" . number_format($arr_cab["valor_total"], 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->MultiCell(30,12,"OBJETO RP:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(160,12,$objeto_rp,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

                $pdf->ln();
                $pdf->MultiCell(30,12,"Observaciones:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(160,12,$arr_cab["observaciones"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

                $pdf->ln();
                $pdf->SetFont('helvetica','B',9);
                $pdf->SetFillColor(153,221,255);
                $pdf->MultiCell(190,6,"PROVEEDOR","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->SetFillColor(255,255,255);
                $pdf->SetTextColor(0,0,0);
                $pdf->SetFont('Helvetica','',8);
                $pdf->MultiCell(30,5,"DOCUMENTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,5,$doc_tercero,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,5,"NOMBRE:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(100,5,$nombre_tercero,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

                if (!empty($arr_det)) {
                    $pdf->ln();
                    $pdf->SetFont('helvetica','B',9);
                    $pdf->SetFillColor(153,221,255);
                    $pdf->MultiCell(190,6,"DISCRIMINACIÓN DE ARTICULOS","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->MultiCell(20,10,"Cod articulo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(60,10,"Nombre articulo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(30,10,"Referencia","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(19,10,"Bodega","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(20,10,"Valor unitario","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(16,10,"Cantidad","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(25,10,"Valor total","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);

                    $pdf->ln();
                    $pdf->SetFillColor(255,255,255);
                    $pdf->SetTextColor(0,0,0);
                    $pdf->SetFont('Helvetica','',8);

                    $lastIndex = count($arr_det) - 1;
                    
                    foreach ($arr_det as $key => $det) {
                        $getY = $pdf->getY();
                        $threshold = ($key === $lastIndex) ? 220 : 260;
                        if ($getY > $threshold) {
                            $pdf->AddPage();
                        }
                        
                        $height = $pdf->getNumLines($det["nombre_articulo"]) * 6;
                        $pdf->MultiCell(20,$height,"$det[cod_articulo]","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(60,$height,"$det[nombre_articulo]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(30,$height,"$det[modelo]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(19,$height,"$det[nombre_bodega]","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(20,$height,"$".number_format($det["valor_unitario"], 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(16,$height,"$det[cantidad_entrada]","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(25,$height,"$".number_format($det["valor_total"], 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();

                        $suma_articulos += $det["valor_total"];
                    }

                    $pdf->SetFont('helvetica','B',8);
                    $pdf->MultiCell(165,5,"TOTAL ENTRADA:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(25,5,"$".number_format($suma_articulos, 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                }

                $pdf->Output("entrada_no_contable_$consecutivo.pdf", 'I');
            }
            die();
        }

    }
    class MYPDF extends TCPDF {
        protected $last_page_flag = false;

        public function Close() {
            $this->last_page_flag = true;
            parent::Close();
        }

		public function Header(){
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
            $this->Cell(164,12,"ENTRADA A ALMACEN",'T',0,'C');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
           
			//**********************************************************
            if(ESTADO=="N"){
                $img_file = "../../assets/img/anulado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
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
            $arr_cab = json_decode($_POST["data_cab"], true);
            
            if ($this->last_page_flag)  {
                $con = new Mysql();
                $sql_rp = "SELECT tercero FROM ccpetrp WHERE vigencia = '$arr_cab[vig_rp]' AND consvigencia = $arr_cab[rp]";
                $row_rp = $con->select($sql_rp);
                $doc_tercero = $row_rp["tercero"];
                $nombre_tercero = getNombreTercero($doc_tercero);
                $sql_funcion = "SELECT id FROM alm_funciones WHERE nombre = 'Entrada No Contable'";
                $funcion_id = $con->select($sql_funcion)["id"];

                $sql_auditoria = "SELECT cedula FROM alm_auditoria WHERE alm_funciones_id = $funcion_id AND consecutivo = $arr_cab[id]";
                $documento = $con->select($sql_auditoria)["cedula"];    
                $nombre_hecho = getNombreTercero($documento);

                $sql_firma = "SELECT funcionario, documento FROM firmaspdf_det WHERE idfirmas = 6 AND estado = 'S' ORDER BY fecha DESC";
				$row_firma = $con->select($sql_firma);

				$nombre_almacenista = strtoupper($row_firma["funcionario"]);
				$documento_almacenista = strtoupper($row_firma["documento"]);

                $this->setY(240);
                $this->setX(30);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(153,221,255);
                $this->cell(70,4,'DATOS DE JEFE DE ALMACEN','LRTB',0,'C',1);
                $this->setX(110);
                $this->cell(70,4,'DATOS DE PROVEEDOR','LRTB',0,'C',1);
                $this->ln();
                $this->setX(30);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(255,255,255);
                $this->MultiCell(70,6," NOMBRE: $nombre_almacenista","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->setX(110);
                $this->MultiCell(70,6," NOMBRE: $nombre_tercero","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->ln();
                $this->setX(30);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(255,255,255);
                $this->MultiCell(70,6," DOCUMENTO: $documento_almacenista","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->setX(110);
                $this->MultiCell(70,6," DOCUMENTO: " . $doc_tercero,"LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->ln();
                $this->setX(30);
                $this->SetFont('helvetica','',6);
                $this->SetFillColor(255,255,255);
                $this->cell(70,15,'Firma','LRTB',0,'C',1);
                $this->setX(110);
                $this->cell(70,15,'Firma','LRTB',0,'C',1);
            }

            $this->setY(280);
			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
			$strDireccion $strTelefono
			$strEmail $strWeb
			EOD;
			$this->SetFont('helvetica', 'I', 6);
			$this->Cell(190,10,'','T',0,'T');
			$this->ln(2);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);

			$this->Cell(50, 10, 'Hecho por: '.$nombre_hecho, 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}

    if($_POST){
        $obj = new RegistroExportController();
        if($_POST['action'] == "pdf"){
            $obj->exportPdf();
        }
    }

?>
