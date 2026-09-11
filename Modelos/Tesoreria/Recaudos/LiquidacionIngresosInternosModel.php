<?php

class LiquidacionIngresosInternosModel extends Mysql {
    private $intConsecutivo;
    private $intIdComp;
    private $strCuentaBanco;
    private $terceroBanco;
    private $strTercero;
    private $strConcepto;
    private $floatTotal;
    private $strFecha;
    private $strFechaFinal;
    private $isSsf;
    private $intComp;
    private $strFechaBusqueda;

    function __construct(){
        parent::__construct();
        $this->intComp = 28;
    }

    public function insertComprobanteCab(int $intConsecutivo,string $strFecha,string $strConcepto,float $floatTotal,$comp =28,$estado = 1){
        $this->intConsecutivo = $intConsecutivo;
        $this->strFecha = $strFecha;
        $this->strConcepto = $strConcepto;
        $this->floatTotal = $floatTotal;
        $sql = "INSERT INTO comprobante_cab(numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado)
        VALUES(?,?,?,?,?,?,?,?,?)";
        $arrData = [$this->intConsecutivo,$this->intComp,$this->strFecha,$this->strConcepto,0,$this->floatTotal,$this->floatTotal,0,$estado];
        $request = $this->insert($sql,$arrData);
        return $request;
    }

    public function insertLiquidacionCab(int $intConsecutivo,string $strFecha,float $floatTotal,string $strConcepto,string $strTercero, string $strMedioPago){
        insertAuditoria("teso_auditoria","teso_funciones_id",8,"Crear",$intConsecutivo, "Liquidar Recaudo Transferencia");
        $this->intConsecutivo = $intConsecutivo;
        $this->strFecha = $strFecha;
        $this->strConcepto = $strConcepto;
        $this->floatTotal = $floatTotal;
        $this->strTercero = $strTercero;
        $strYear = explode("-",$strFecha)[0];
        $sql="INSERT INTO tesorecaudotransferencialiquidar(id_recaudo,fecha,vigencia,concepto,tercero,valortotal,estado,medio_pago)
        VALUES(?,?,?,?,?,?,?,?)";
        $arrData = [$this->intConsecutivo,$this->strFecha,$strYear,$this->strConcepto,$this->strTercero,$this->floatTotal,"S",$strMedioPago];
        $request = $this->insert($sql,$arrData);

        return $request;
    }

    public function insertLiquidacionDet(int $intConsecutivo,array $arrData,int $intCausacion,int $intConsecLiquid,string $strTercero){
        $this->intConsecutivo = $intConsecutivo;
        $this->intCausacion = $intCausacion;
        $this->strTercero = $strTercero;
        $vigencia = date("Y");
        $request = 0;
        foreach ($arrData as $data) {
            $centroCosto = getCentroCosto($data['seccion']['codigo']);
            if($intCausacion == 1){
                $arrIngreso = getIngresosDet($data['ingreso']['codigo']);
                foreach ($arrIngreso as $ingreso) {
                    $arrConcepto = getConceptoDet($ingreso['concepto'],4,"C",$centroCosto['id_cc']);
                    foreach($arrConcepto as $concepto){
                        $intPorcentaje = $ingreso['porcentaje'];
                        $debito = 0;
                        $credito = 0;
                        if($concepto['debito'] == "S"){
                            $debito=$data['valor']*($intPorcentaje/100);
                        }else{
                            $credito=$data['valor']*($intPorcentaje/100);
                        }
                        $sql="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,numerotipo,tipo_comp)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?)";
                        $arrValuesDet = [
                            $this->intComp.' '.$intConsecLiquid,
                            $concepto['cuenta'],
                            $this->strTercero,
                            $centroCosto['id_cc'],
                            'Causacion '.strtoupper($data['ingreso']['codigo'])." ".$data['ingreso']['nombre'],
                            $debito,
                            $credito,
                            1,
                            $vigencia,
                            $intConsecLiquid,
                            $this->intComp
                        ];
                        $this->insert($sql,$arrValuesDet);
                    }
                }
            }
            $sql="INSERT INTO tesorecaudotransferencialiquidar_det (id_recaudo,ingreso,valor,estado,cc,fuente)
            VALUES(?,?,?,?,?,?)";
            $arrValues = [$this->intConsecutivo,$data['ingreso']['codigo'],$data['valor'],'S',$data['seccion']['codigo'],$data['fuente']['codigo']];
            $request = $this->insert($sql,$arrValues);
        }
        return $request;
    }

    public function selectRecaudoTransferenciaLiquidar(int $intConsecutivo){
        $this->intConsecutivo = $intConsecutivo;
        $sql = "SELECT * FROM tesorecaudotransferencialiquidar WHERE id_recaudo = $this->intConsecutivo";
        $request = $this->select($sql);
        if(!empty($request)){
            $sqlCompCab = "SELECT * FROM comprobante_cab WHERE numerotipo = $this->intConsecutivo AND tipo_comp = 28";
            $arrComp = $this->select($sqlCompCab);
            $sqlCompDet = "SELECT * FROM comprobante_det WHERE numerotipo = {$arrComp['numerotipo']} AND tipo_comp = {$arrComp['tipo_comp']}";
            $arrCompDet = $this->select_all($sqlCompDet);
            $request['comprobante']['cab'] = $arrComp;
            $request['comprobante']['det'] = $arrCompDet;
        }
        return $request;
    }

    public function selectDatos($data){
        $intPaginaActual = $data['pagina'];
        $intPaginas = $data['paginas'];
        $limit ="";
        $intInicio = ($intPaginaActual-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }

        $strFechaInicial = $data['fecha_inicial'];
        $strFechaFinal = $data['fecha_final'];
        $this->strFechaBusqueda = "AND tr.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'";
        if($data['buscar'] != ''){
            $strBuscar = $data['buscar'];
            $this->strFechaBusqueda = '';
        }

        if($data['codigo'] != ''){
            $strCodigo = "AND tr.id_recaudo = $data[codigo]";
            $this->strFechaBusqueda = '';
        }
        
        if($data['liquidacion'] != ''){
            $strLiquidacion = "AND tr.idcomp = $data[liquidacion]";
            $this->strFechaBusqueda = '';
        }
        if($data['documento'] != ''){
            $strDocumento = "AND tr.tercero = $data[documento]";
            $this->strFechaBusqueda = '';
        }
        
        $sql = "SELECT tr.id_recaudo,
        tr.idcomp,
        DATE_FORMAT(tr.fecha,'%d/%m/%Y') as fecha,
        tr.concepto,
        tr.valortotal,
        tr.tercero,
        tr.estado,
        tr.medio_pago
        FROM tesorecaudotransferencialiquidar tr
        WHERE (tr.concepto like '$strBuscar%' OR tr.id_recaudo like '$strBuscar%') AND tr.tipo_mov='101'
        $this->strFechaBusqueda $strLiquidacion $strCodigo $strDocumento
        ORDER BY tr.id_recaudo DESC $limit";

        $request = $this->select_all($sql);

        $sqlTotal = "SELECT count(*) as total
        FROM tesorecaudotransferencialiquidar tr
        WHERE (tr.concepto like '$strBuscar%' OR tr.id_recaudo like '$strBuscar%') AND tr.tipo_mov='101'
        $this->strFechaBusqueda $strLiquidacion $strCodigo $strDocumento
        ORDER BY tr.id_recaudo DESC";

        $totalRecords = $this->select($sqlTotal)['total'];

        if(!empty($request)){
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $idComp = $request[$i]['id_recaudo'];
                $request[$i]['medio_pago'] = $request[$i]['medio_pago'] == 1 ? "CSF" : "SSF";
                $request[$i]['nombre'] = $request[$i]['tercero'] !="" ? getNombreTercero($request[$i]['tercero']) : "";
                $request[$i]['total_format'] = formatNum($request[$i]['valortotal']);
                $request[$i]['recaudo_transferencia'] = $this->selectRecaudo($idComp);
            }
        }

        $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        $startPage = max(1, $intPaginaActual - floor(CANT_BTNS / 2));

        if ($startPage + CANT_BTNS - 1 > $totalPages ) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }

        $limitPages = min($startPage + CANT_BTNS, $totalPages+1);

        $arrResponse = array(
            "data"=>$request,
            "start_page"=>$startPage,
            "limit_page"=>$limitPages,
            "total_pages"=>$totalPages,
        );

        return $arrResponse;
    }

    private function selectRecaudo($id){
        $sql = "SELECT id_recaudo FROM tesorecaudotransferencia WHERE estado = 'S' AND idcomp = ?";
        $recaudo = $this->select($sql,[$id]);
        return !empty($recaudo) ? $recaudo['id_recaudo'] : 0;
    }

    public function selectDato(int $id){
        $sql = "SELECT * FROM tesorecaudotransferencialiquidar WHERE id_recaudo = ?";
        $request = $this->select($sql,[$id]);

        $sqlDet = "SELECT
        det.ingreso as codigo_ingreso,
        det.valor,
        det.estado,
        det.cc as codigo_seccion,
        COALESCE(seccion.nombre,'') as nombre_seccion,
        det.fuente as codigo_fuente,
        COALESCE(f.nombre,'') as nombre_fuente,
        COALESCE(i.nombre,'') as nombre_ingreso
        FROM tesorecaudotransferencialiquidar_det det
        LEFT JOIN pptoseccion_presupuestal seccion ON det.cc = seccion.id_seccion_presupuestal
        LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
        INNER JOIN tesoingresos i ON det.ingreso = i.codigo
        WHERE id_recaudo = ?";

        $sql = "SELECT id_recaudo FROM tesorecaudotransferencia WHERE estado = 'S' AND idcomp = ?";
        $request['recaudo_transferencia'] = $this->selectRecaudo($request['id_recaudo']);

        $request['det'] = $this->select_all($sqlDet,[$id]);
        $request['nombre_tercero'] = getNombreTercero($request['tercero']);
        return $request;
    }

    public function deleteDatos(int $id){
        $sql = "SELECT * FROM tesorecaudotransferencialiquidar WHERE id_recaudo = ?";
        $request = $this->select($sql,[$id]);

        $return ="";
        if(!empty($request)){
            $sql = "UPDATE tesorecaudotransferencialiquidar SET estado = ? WHERE id_recaudo = ?";
            $return = $this->update($sql,["N",$id]);

            $sql = "UPDATE comprobante_cab SET estado = ? WHERE numerotipo = ? AND tipo_comp =?";
            $return = $this->update($sql,[0,$id,$this->intComp]);
        }

        return $return;
    }

    public function selectIngresoRecaudo(int $intRecaudo,string $strEstado, string $strMov,$intConsecutivo = ""){
        $condicion = "";
        $this->intConsecutivo = $intRecaudo;
        if($this->intConsecutivo !=""){
            $condicion =" AND idcomp = $this->intConsecutivo";
        }
        $sql = "SELECT * FROM tesorecaudotransferencia
        WHERE tipo_mov = '$strMov' AND estado = '$strEstado' $condicion";
        $request = $this->select($sql);
        return $request;
    }
}