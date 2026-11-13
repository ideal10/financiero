<?php
    
	require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    session_start();
  
    if($_POST){
        
        $obj = new RecaudoFactura();
        if($_POST['action'] == 'search'){
            $currentPage = intval($_POST['page']); 
            $obj->show(
                $_POST['intConsecutivo'],
                $_POST['intCodigoUsuario'],
                $_POST['intNumeroFactura'],
                $_POST['dateInicio'],
                $_POST['dateFinal'],
                $currentPage
            );
        }
    }

    class RecaudoFactura{
        private $linkbd;
        private $strCodigo;
        private $strConsecutivo;
        private $strFactura;
        private $dateInicio;
        private $dateFinal;
        public function __construct(){
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }

        public function show(string $consecutivo,string $codigo,string $factura, string $fechaInicio, string $fechaFinal,int $currentPage){

            if($fechaInicio !="" && $fechaFinal ==""){
                $arrResponse = ["status"=>false,"msg"=>"Para buscar por fechas, debe llenar ambos campos. Inténtelo de nuevo."];
            }elseif($fechaInicio =="" && $fechaFinal !=""){
                $arrResponse = ["status"=>false,"msg"=>"Para buscar por fechas, debe llenar ambos campos. Inténtelo de nuevo."];
            }else{
                $this->strCodigo = $codigo;
                $this->strFactura = $factura;
                $this->strConsecutivo = $consecutivo;
                $dateRange ="";
                $perPage = 200;
                $startRows = ($currentPage-1) * $perPage;
                $totalRows = 0;
                if($fechaInicio !="" && $fechaFinal !=""){
                    $arrFechaInicio = explode("/",$fechaInicio);
                    $arrFechaFinal = explode("/",$fechaFinal);

                    $this->dateInicio = date_format(date_create($arrFechaInicio[2]."-".$arrFechaInicio[1]."-".$arrFechaInicio[0]),"Y-m-d");
                    $this->dateFinal = date_format(date_create($arrFechaFinal[2]."-".$arrFechaFinal[1]."-".$arrFechaFinal[0]),"Y-m-d");

                    $dateRange = " AND recaudo.fecha_recaudo >= '$this->dateInicio' AND recaudo.fecha_recaudo <= '$this->dateFinal'";
                }
                $sql = "SELECT 
                        recaudo.id,
                        recaudo.codigo_recaudo as consecutivo,
                        DATE(recaudo.fecha_recaudo) as fecha,
                        DATE_FORMAT(recaudo.fecha_recaudo,'%d/%m/%Y') as fecha_recaudo,
                        recaudo.cod_usuario, 
                        recaudo.suscriptor as nombre,
                        recaudo.numero_factura,
                        recaudo.descuento_intereses as descuento,
                        recaudo.medio_pago,
                        recaudo.valor_pago,
                        recaudo.usuario as realiza,
                        recaudo.estado,
                        banco.ncuentaban AS cuenta_bancaria
                        FROM srv_recaudo_factura recaudo
                        JOIN tesobancosctas banco ON recaudo.numero_cuenta = banco.cuenta
                        WHERE recaudo.cod_usuario LIKE '$this->strCodigo%' AND recaudo.codigo_recaudo LIKE '$this->strConsecutivo%'
                        AND recaudo.numero_factura LIKE '$this->strFactura%' $dateRange 
                        ORDER BY recaudo.codigo_recaudo DESC LIMIT $startRows, $perPage
                        
                ";
                $request = ($legacyQueryResult = mysqli_query($this->linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : null;
                $totalRows = intval(mysqli_query($this->linkbd,
                "SELECT count(*) as total 
                FROM srv_recaudo_factura recaudo
                JOIN tesobancosctas banco ON recaudo.numero_cuenta = banco.cuenta
                WHERE recaudo.cod_usuario LIKE '$this->strCodigo%' 
                AND recaudo.numero_factura LIKE '$this->strFactura%' AND recaudo.codigo_recaudo LIKE '$this->strConsecutivo%' $dateRange")->fetch_assoc()['total']);
                $totalPages = $totalRows > 0 ? ceil($totalRows/$perPage) : 1;
                $arrResponse = ["status"=>true,"data"=>$request,"total"=>$totalRows,"total_pages"=>$totalPages];
            }
            
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }
    }