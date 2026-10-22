<?php
class MYPDF extends TCPDF {
    private $intConsecutivo;
    private $strFecha;
    private $strTitulo;
    private $strModulo;
    private $estado;
    protected $last_page_flag = false;

    public function Close() {
        $this->last_page_flag = true;
        parent::Close();
    }

    public function Header()
    {
        $arrData = explode(",",$this->getHeaderData()['string']);   
        $this->intConsecutivo = $arrData[0];
        $this->strFecha = $arrData[1];
        $this->strTitulo = $arrData[2];
        $this->strModulo = $arrData[3];
        $this->estado = $arrData[4];
        $request = configBasica();
        $strNit = $request['nit'];
        $strRazon = $request['razonsocial'];
        //Parte Izquierda
        $this->Image(URL.'/imagenes/escudo.jpg',  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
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
        $this->Cell(164,12,$this->strModulo." - " .$this->strTitulo,'T',0,'C');


        $this->SetFont('helvetica','B',7);
        $this->SetY(10);
        $this->SetX(167);
        $this->Cell(30,7," FECHA: ".$this->strFecha,"L",0,'L');
        $this->SetY(17);
        $this->SetX(167);
        $this->Cell(35,6," NUMERO: ". $this->intConsecutivo,"L",0,'L');

        if($this->estado=="N"){
            $img_file = "assets/img/anulado.png";
            $this->SetAlpha(0.35);
            $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
            $this->SetAlpha(1);
        }

        //**********************************************************
        $this->SetFont('times','B',10);
        $this->ln(12);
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

        if ($this->last_page_flag) {
            $con = new Mysql();      

            $sql_firma = "SELECT funcionario, nomcargo FROM firmaspdf_det WHERE idfirmas = 6 AND estado = 'S' ORDER BY fecha DESC";
            $row_firma = $con->select($sql_firma);

            $nombre = strtoupper($row_firma["funcionario"]);
            $cargo = strtoupper($row_firma["nomcargo"]);

            $this->setY(240);
            $this->setX(70);
            $this->SetFont('helvetica','B',6);
            $this->SetFillColor(153,221,255);
            $this->cell(70,4,'DATOS DE AUTORIZANTE','LRTB',0,'C',1);
            $this->ln();
            $this->setX(70);
            $this->SetFont('helvetica','B',6);
            $this->SetFillColor(255,255,255);
            $this->MultiCell(70,6," NOMBRE: " . $nombre,"LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
            $this->ln();
            $this->setX(70);
            $this->SetFont('helvetica','B',6);
            $this->SetFillColor(255,255,255);
            $this->MultiCell(70,6," CARGO: " . $cargo,"LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
            $this->ln();
            $this->setX(70);
            $this->SetFont('helvetica','',6);
            $this->SetFillColor(255,255,255);
            $this->cell(70,20,'Firma','LRTB',0,'C',1);
        } else {
        // ... footer for the normal page ...
        }

       
        
        $this->setY(280);
		$this->SetFont('helvetica', 'I', 8);
        $txt = <<<EOD
        $strDireccion $strTelefono
        $strEmail $strWeb
        EOD;
        $this->SetFont('helvetica', 'I', 6);
        $this->Cell(277,10,'','T',0,'T');
        $this->ln(2);
        $this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);

        $this->Cell(50, 10, 'Hecho por: '.$strUsuario, 00, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(30, 10, 'Impreso por: '.$strUsuario, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(30, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
        //$this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(30, 10, '', 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
        $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}
$con = new Mysql();       
$dataCab = $data['data_cab'];
$dataProductos = json_decode($data['data_productos'], true);
$codigo = $dataCab['codigo'];
$fecha = $dataCab['fecha'];
$estado = $dataCab['estado'];
$strFileName = $data['nombre_archivo'];
$strModulo = $data['modulo'];
$strTitulo = $data['titulo_pagina'];
$arrFecha = explode("-",$fecha);
$strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];

$sql_paa = "
    SELECT 
        paa.duracionest,paa.dias, 
        modalidad.nombre AS nombre_modalidad, 
        fuente.nombre AS nombre_fuente, 
        paa.fechaestinicio, 
        paa.contacto_respon, 
        paa.valortotalest AS valor_estimado, 
        paa.descripcion
    FROM 
        contraplancompras AS paa
	JOIN 
        plan_modalidad_seleccion AS modalidad ON modalidad.codigo = paa.modalidad
	JOIN 
        plan_fuentes_paa AS fuente ON fuente.codigo = paa.fuente
	WHERE
        paa.vigencia = '$dataCab[vigencia]'
        AND paa.codplan = '$dataCab[codigo_paa]'
";

$row_paa = $con->select($sql_paa);

$nombreModalidad = $row_paa["nombre_modalidad"];
$nombreFuente = $row_paa["nombre_fuente"];
$codMes = $año = date("m", strtotime($row_paa["fechaestinicio"]));
$duracionEstimada = $row_paa["duracionest"];
$dias = $row_paa["dias"];
$responsable = strtoupper($row_paa["contacto_respon"]);
$valorEstimado = $row_paa["valor_estimado"];
$descripcion = $row_paa["descripcion"];
$sql_mes = "SELECT nombre FROM meses WHERE id = $codMes";
$row_mes = $con->select($sql_mes);

$nombreMes = $row_mes["nombre"];
$objeto = "QUE EL PLAN ANUAL DE ADQUSICIÓN MUNICIPAL CON CÓDIGO " . $dataCab['codigo_paa'] . " CUYA DESCRIPCIÓN ES " . $descripcion . ", SE ENCUENTRAN INCLUIDOS LOS SERVICIOS Y/O ELEMENTOS QUE SE DETALLAN A CONTINUACIÓN";

$pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
$pdf->setHeaderData("",0,"","$codigo,$strFecha,$strTitulo,$strModulo,$estado");
$pdf->SetDocInfoUnicode (true);
// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('IDEALSAS');
$pdf->SetTitle($strTitulo);
$pdf->SetSubject($strTitulo);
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
$pdf->AddPage();

$pdf->SetFont('helvetica','B',9);
$pdf->SetFillColor(153,221,255);
$pdf->MultiCell(190,8,"EL FUNCIONARIO AUTORIZANTE HACE CONSTAR","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->ln();
$pdf->SetFillColor(255,255,255);
$pdf->SetTextColor(0,0,0);
$pdf->SetFont('Helvetica','',8);
$pdf->MultiCell(30,5,"Vigencia:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(25,5,$dataCab['vigencia'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(30,5,"Certificado N°:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(35,5,$dataCab['codigo'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(30,5,"Fecha certificado:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$fechaPaaObj = !empty($dataCab['fecha']) ? date_create($dataCab['fecha']) : false;
$pdf->MultiCell(40,5,$fechaPaaObj !== false ? date_format($fechaPaaObj,'d/m/Y') : "","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();

$pdf->MultiCell(30,5,"Código plan anual:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(25,5,$dataCab['codigo_paa'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(30,5,"Valor plan anual:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(35,5,"$".number_format($dataCab['valor_paa'], 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(30,5,"Valor solicitado:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(40,5,"$".number_format($dataCab['valor_solicitado'], 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();

$pdf->MultiCell(30,5,"Modalidad selección:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(55,5,$nombreModalidad,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(35,5,"Fuente:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(70,5,$nombreFuente,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();

$pdf->MultiCell(30,5,"Mes a contratar:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(55,5,$nombreMes,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(35,5,"Duración estimada:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(70,5,"$duracionEstimada meses y $dias dias","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();

$pdf->MultiCell(30,5,"Responsable:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(160,5,$responsable,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

$pdf->ln();

$pdf->MultiCell(30, 25, "Certifica:", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
$pdf->MultiCell(160, 25, $objeto, "LRBT", 'J', true, 0, '', '', true, 0, false, true, 0, 'M', true);

$pdf->ln();

$pdf->SetFont('helvetica','B',9);
$pdf->SetFillColor(153,221,255);
$pdf->MultiCell(190,5,"PRODUCTOS INCLUIDOS EN EL PLAN ANUAL DE ADQUISICIÓN MUNICIPAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->SetFont('Helvetica','',8);
$pdf->SetFillColor(255,255,255);
$pdf->ln();
$pdf->MultiCell(20,10,"Item","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(40,10,"Código producto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(110,10,"Descripción","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->MultiCell(20,10,"Ingresa almacén","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
$pdf->ln();
$pdf->SetFont('helvetica','',8);
$pdf->SetFillColor(255,255,255);
$fill = true;
$lastIndex = count(is_array($dataProductos ?? null) ? $dataProductos : []) - 1;
foreach ($dataProductos as $key => $item) {
    $getY = $pdf->getY();
    $threshold = ($key === $lastIndex) ? 220 : 260;
    if ($getY > $threshold) {
        $pdf->AddPage();
    }

    $height = $pdf->getNumLines($item['nombre'])*5;

    $pdf->MultiCell(20,$height,$key+1,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(40,$height,$item['codigo_aprobado'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(110,$height,$item['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(20,$height,$item['ingresa_almacen'] == '1' ? 'Si' : 'No',"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
    $fill = !$fill;
}
    
$pdf->Output($strFileName.'.pdf', 'I');
?>